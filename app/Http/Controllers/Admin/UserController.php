<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    use PasswordValidationRules;

    public function index(Request $request): Response
    {
        $search = $this->queryString($request, 'search');
        $roleFilter = $this->queryString($request, 'role');
        $status = $this->queryString($request, 'status');

        $query = User::query()
            ->staff()
            ->with('roles:id,name,label')
            ->latest('id');

        if ($search !== null) {
            $like = '%'.$search.'%';
            $query->where(function (Builder $builder) use ($like): void {
                $builder->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        if ($roleFilter !== null) {
            $query->whereHas('roles', fn (Builder $q) => $q->where('name', $roleFilter));
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        /** @var User $actor */
        $actor = $request->user();
        $actorIsAdmin = $actor->isAdmin();

        $users = $query->paginate(20)->withQueryString()->through(fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_active' => $user->is_active,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'roles' => $user->roles->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => $role->label,
            ])->values()->all(),
            'can_edit' => $actorIsAdmin || ! $user->roles->contains('name', Role::ADMIN),
            'is_self' => $user->is($actor),
        ]);

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $roleFilter,
                'status' => $status,
            ],
            'roles' => $this->staffRoleOptions(true),
            'actor_is_admin' => $actorIsAdmin,
        ]);
    }

    public function create(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        return Inertia::render('admin/users/form', [
            'mode' => 'create',
            'staff_user' => null,
            'roles' => $this->staffRoleOptions($actor->isAdmin()),
            'actor_is_admin' => $actor->isAdmin(),
        ]);
    }

    public function store(Request $request, ActivityLogger $activity): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $actorIsAdmin = $actor->isAdmin();

        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-().\s]+$/'],
            'password' => ['required', 'string', Password::default(), 'confirmed', 'max:255'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', 'distinct', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
        ]);

        $selectedRoles = Role::query()->with('permissions:id,name')->whereIn('id', $data['roles'])->get();

        if ($selectedRoles->contains('name', Role::ADMIN) && ! $actorIsAdmin) {
            abort(403, 'Only administrators can assign the administrator role.');
        }

        $this->ensureHasAdminAccessRole($selectedRoles);

        $user = DB::transaction(function () use ($data, $selectedRoles): User {
            $user = new User;
            $user->forceFill([
                'name' => trim((string) $data['name']),
                'email' => Str::lower(trim((string) $data['email'])),
                'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
                'password' => (string) $data['password'],
                'is_active' => (bool) $data['is_active'],
                'email_verified_at' => now(),
            ]);
            $user->save();
            $user->roles()->sync($selectedRoles->pluck('id')->all());

            return $user;
        });

        $activity->log('admin_user.created', 'Staff user '.$user->email.' created', $user, [
            'email' => $user->email,
            'roles' => $selectedRoles->pluck('name')->values()->all(),
            'is_active' => $user->is_active,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Staff user created.']);

        return to_route('admin.users.show', $user);
    }

    public function show(Request $request, User $user): Response
    {
        abort_unless($user->isStaff(), 404);

        /** @var User $actor */
        $actor = $request->user();
        $user->load('roles:id,name,label');

        $recentActivity = ActivityLog::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(10)
            ->get(['id', 'event', 'description', 'created_at'])
            ->map(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'event' => $log->event,
                'description' => $log->description,
                'created_at' => $log->created_at->toIso8601String(),
            ])
            ->all();

        return Inertia::render('admin/users/show', [
            'staff_user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'roles' => $user->roles->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'label' => $role->label,
                ])->values()->all(),
                'is_self' => $user->is($actor),
                'can_edit' => $actor->isAdmin() || ! $user->roles->contains('name', Role::ADMIN),
            ],
            'recent_activity' => $recentActivity,
        ]);
    }

    public function edit(Request $request, User $user): Response
    {
        abort_unless($user->isStaff(), 404);

        /** @var User $actor */
        $actor = $request->user();
        if ($user->hasRole(Role::ADMIN) && ! $actor->isAdmin()) {
            abort(403, 'Only administrators can modify administrator accounts.');
        }

        $user->load('roles:id,name,label');

        return Inertia::render('admin/users/form', [
            'mode' => 'edit',
            'staff_user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'role_ids' => $user->roles->pluck('id')->values()->all(),
                'is_self' => $user->is($actor),
                'is_last_active_admin' => $this->isLastActiveAdmin($user),
            ],
            'roles' => $this->staffRoleOptions($actor->isAdmin()),
            'actor_is_admin' => $actor->isAdmin(),
        ]);
    }

    public function update(Request $request, User $user, ActivityLogger $activity): RedirectResponse
    {
        abort_unless($user->isStaff(), 404);

        /** @var User $actor */
        $actor = $request->user();
        $actorIsAdmin = $actor->isAdmin();

        if ($user->hasRole(Role::ADMIN) && ! $actorIsAdmin) {
            abort(403, 'Only administrators can modify administrator accounts.');
        }

        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        if ($request->input('password') === '') {
            $request->merge(['password' => null, 'password_confirmation' => null]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-().\s]+$/'],
            'password' => ['nullable', 'string', Password::default(), 'confirmed', 'max:255'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', 'distinct', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
        ]);

        $selectedRoles = Role::query()->with('permissions:id,name')->whereIn('id', $data['roles'])->get();
        $selectedRoleNames = $selectedRoles->pluck('name')->all();
        $selectedHasAdmin = in_array(Role::ADMIN, $selectedRoleNames, true);
        $nextActive = (bool) $data['is_active'];

        if (! $nextActive && $user->ownedProducts()->exists()) {
            throw ValidationException::withMessages([
                'is_active' => 'Reassign this admin’s products before deactivating the account.',
            ]);
        }

        $retainsProductAccess = $selectedHasAdmin || $selectedRoles->contains(
            fn (Role $role): bool => $role->permissions->contains(fn ($permission): bool => in_array($permission->name, ['products.manage', 'products.manage_own'], true)),
        );
        if ($user->ownedProducts()->exists() && ! $retainsProductAccess) {
            throw ValidationException::withMessages([
                'roles' => 'Reassign this admin’s products before removing product-management access.',
            ]);
        }

        if (! $actorIsAdmin && $selectedHasAdmin) {
            abort(403, 'Only administrators can assign the administrator role.');
        }

        $this->ensureHasAdminAccessRole($selectedRoles);

        if ($user->is($actor) && ! $nextActive) {
            throw ValidationException::withMessages([
                'is_active' => 'You cannot deactivate your own account.',
            ]);
        }

        if ($this->isLastActiveAdmin($user)) {
            if (! $nextActive) {
                throw ValidationException::withMessages([
                    'is_active' => 'You cannot deactivate the last active administrator.',
                ]);
            }

            if (! $selectedHasAdmin) {
                throw ValidationException::withMessages([
                    'roles' => 'You cannot remove the administrator role from the last active administrator.',
                ]);
            }
        }

        $previousEmail = $user->email;
        $previousName = $user->name;
        $previousPhone = $user->phone;
        $previousActive = (bool) $user->is_active;
        $previousRoles = $user->roles()->orderBy('name')->pluck('name')->all();
        $newEmail = Str::lower(trim((string) $data['email']));
        $emailChanged = $previousEmail !== $newEmail;
        $passwordChanged = filled($data['password'] ?? null);

        DB::transaction(function () use ($user, $data, $newEmail, $emailChanged, $passwordChanged, $nextActive, $selectedRoles): void {
            $updates = [
                'name' => trim((string) $data['name']),
                'email' => $newEmail,
                'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
                'is_active' => $nextActive,
            ];

            if ($passwordChanged) {
                $updates['password'] = (string) $data['password'];
                $updates['is_oauth_user'] = false;
            }

            if ($emailChanged) {
                $updates['email_verified_at'] = null;
            }

            $user->forceFill($updates)->save();
            $user->roles()->sync($selectedRoles->pluck('id')->all());
        });

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        $nextRoles = $selectedRoles->sortBy('name')->pluck('name')->values()->all();
        $changedKeys = [];
        if ($previousName !== $user->name) {
            $changedKeys[] = 'name';
        }
        if ($emailChanged) {
            $changedKeys[] = 'email';
        }
        if ($previousPhone !== $user->phone) {
            $changedKeys[] = 'phone';
        }
        if ($previousActive !== $user->is_active) {
            $changedKeys[] = 'is_active';
        }
        if ($previousRoles !== $nextRoles) {
            $changedKeys[] = 'roles';
        }
        if ($passwordChanged) {
            $changedKeys[] = 'password';
        }

        $activity->log('admin_user.updated', 'Staff user '.$user->email.' updated', $user, [
            'changed_keys' => $changedKeys,
            'email_reset_verification' => $emailChanged,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $emailChanged
                ? 'Staff user updated. A verification email has been sent to the new address.'
                : 'Staff user updated.',
        ]);

        return to_route('admin.users.show', $user);
    }

    public function destroy(Request $request, User $user, ActivityLogger $activity): RedirectResponse
    {
        abort_unless($user->isStaff(), 404);

        /** @var User $actor */
        $actor = $request->user();

        if ($user->hasRole(Role::ADMIN) && ! $actor->isAdmin()) {
            abort(403, 'Only administrators can delete administrator accounts.');
        }

        if ($user->is($actor)) {
            throw ValidationException::withMessages([
                'user' => 'You cannot delete your own account.',
            ]);
        }

        if ($user->ownedProducts()->exists()) {
            throw ValidationException::withMessages([
                'user' => 'Reassign this admin’s products before deleting the account.',
            ]);
        }

        if ($this->isLastActiveAdmin($user)) {
            throw ValidationException::withMessages([
                'user' => 'You cannot delete the last active administrator.',
            ]);
        }

        $email = $user->email;

        DB::transaction(function () use ($user): void {
            $user->roles()->detach();
            $user->delete();
        });

        $activity->log('admin_user.deleted', 'Staff user '.$email.' deleted', null, ['email' => $email]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Staff user deleted.']);

        return to_route('admin.users.index');
    }

    private function isLastActiveAdmin(User $target): bool
    {
        if (! $target->is_active || ! $target->hasRole(Role::ADMIN)) {
            return false;
        }

        return User::query()
            ->where('is_active', true)
            ->whereKeyNot($target->id)
            ->whereHas('roles', fn (Builder $query) => $query->where('name', Role::ADMIN))
            ->count() === 0;
    }

    /**
     * @param  Collection<int, Role>  $roles
     */
    private function ensureHasAdminAccessRole($roles): void
    {
        $hasAdminAccess = $roles->contains(function (Role $role): bool {
            return $role->name === Role::ADMIN
                || $role->permissions->contains('name', 'admin.access');
        });

        if (! $hasAdminAccess) {
            throw ValidationException::withMessages([
                'roles' => 'Assign at least one role that grants admin panel access.',
            ]);
        }
    }

    /**
     * @return list<array{id: int, name: string, label: string, description: string|null, has_admin_access: bool}>
     */
    private function staffRoleOptions(bool $includeAdmin): array
    {
        return array_values(Role::query()
            ->with('permissions:id,name')
            ->when(! $includeAdmin, fn (Builder $q) => $q->where('name', '!=', Role::ADMIN))
            ->where('name', '!=', Role::CUSTOMER)
            ->orderBy('label')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => $role->label,
                'description' => $role->description,
                'has_admin_access' => $role->name === Role::ADMIN || $role->permissions->contains('name', 'admin.access'),
            ])
            ->all());
    }

    private function queryString(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
