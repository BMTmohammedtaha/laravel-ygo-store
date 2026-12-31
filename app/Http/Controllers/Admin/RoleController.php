<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $actorIsAdmin = $actor->isAdmin();

        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->orderByDesc('is_system')
            ->orderBy('label')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => $role->label,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'users_count' => (int) $role->getAttribute('users_count'),
                'permissions_count' => (int) $role->getAttribute('permissions_count'),
                'can_edit' => $actorIsAdmin && ! $role->is_system,
                'can_delete' => $actorIsAdmin && ! $role->is_system && (int) $role->getAttribute('users_count') === 0,
            ])
            ->all();

        return Inertia::render('admin/roles/index', [
            'roles' => $roles,
            'actor_is_admin' => $actorIsAdmin,
        ]);
    }

    public function create(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isAdmin(), 403, 'Only administrators can create roles.');

        return Inertia::render('admin/roles/form', [
            'mode' => 'create',
            'role' => null,
            'permission_groups' => $this->permissionGroups(),
            'read_only' => false,
        ]);
    }

    public function store(Request $request, ActivityLogger $activity): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isAdmin(), 403, 'Only administrators can create roles.');

        if (is_string($request->input('name'))) {
            $request->merge(['name' => Str::lower(trim($request->input('name')))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:roles,name'],
            'label' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);

        $permissionIds = array_values(array_map('intval', $data['permissions'] ?? []));

        $role = DB::transaction(function () use ($data, $permissionIds): Role {
            $role = Role::query()->create([
                'name' => Str::lower(trim((string) $data['name'])),
                'label' => trim((string) $data['label']),
                'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
                'is_system' => false,
            ]);

            $role->permissions()->sync($permissionIds);

            return $role;
        });

        $activity->log('role.created', 'Role '.$role->name.' created', $role, [
            'name' => $role->name,
            'permissions_count' => count($permissionIds),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Role created.']);

        return to_route('admin.roles.index');
    }

    public function edit(Request $request, Role $role): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $role->load('permissions:id,name');

        $readOnly = $role->is_system || ! $actor->isAdmin();

        return Inertia::render('admin/roles/form', [
            'mode' => 'edit',
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => $role->label,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'permission_ids' => $role->permissions->pluck('id')->values()->all(),
                'users_count' => $role->users()->count(),
            ],
            'permission_groups' => $this->permissionGroups(),
            'read_only' => $readOnly,
        ]);
    }

    public function update(Request $request, Role $role, ActivityLogger $activity): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isAdmin(), 403, 'Only administrators can update roles.');

        if ($role->is_system) {
            throw ValidationException::withMessages([
                'role' => 'System roles cannot be modified.',
            ]);
        }

        if (is_string($request->input('name'))) {
            $request->merge(['name' => Str::lower(trim($request->input('name')))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('roles', 'name')->ignore($role->id)],
            'label' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);

        $permissionIds = array_values(array_map('intval', $data['permissions'] ?? []));

        DB::transaction(function () use ($role, $data, $permissionIds): void {
            $role->update([
                'name' => Str::lower(trim((string) $data['name'])),
                'label' => trim((string) $data['label']),
                'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            ]);

            $role->permissions()->sync($permissionIds);
        });

        $activity->log('role.updated', 'Role '.$role->name.' updated', $role, [
            'name' => $role->name,
            'permissions_count' => count($permissionIds),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Role updated.']);

        return to_route('admin.roles.index');
    }

    public function destroy(Request $request, Role $role, ActivityLogger $activity): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isAdmin(), 403, 'Only administrators can delete roles.');

        if ($role->is_system) {
            throw ValidationException::withMessages([
                'role' => 'System roles cannot be deleted.',
            ]);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Reassign users before deleting this role.',
            ]);
        }

        $name = $role->name;

        DB::transaction(function () use ($role): void {
            $role->permissions()->detach();
            $role->delete();
        });

        $activity->log('role.deleted', 'Role '.$name.' deleted', null, ['name' => $name]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Role deleted.']);

        return to_route('admin.roles.index');
    }

    /**
     * @return list<array{group: string, label: string, permissions: list<array{id: int, name: string, label: string}>}>
     */
    private function permissionGroups(): array
    {
        return array_values(Permission::query()
            ->orderBy('group')
            ->orderBy('name')
            ->get(['id', 'name', 'label', 'group'])
            ->groupBy('group')
            ->sortKeys()
            ->map(fn ($items, $group): array => [
                'group' => (string) $group,
                'label' => Str::headline((string) $group),
                'permissions' => array_values($items->map(fn (Permission $permission): array => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'label' => $permission->label,
                ])->all()),
            ])
            ->all());
    }
}
