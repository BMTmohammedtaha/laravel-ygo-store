<?php

namespace App\Models;

use App\Concerns\HasTeams;
use App\Services\Auth\RoleProvisioner;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property int|null $current_team_id
 * @property string|null $phone
 * @property string|null $avatar_path
 * @property bool $is_active
 * @property bool $is_oauth_user
 * @property Carbon|null $last_login_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team|null $currentTeam
 * @property-read Collection<int, Team> $ownedTeams
 * @property-read Collection<int, Membership> $teamMemberships
 * @property-read Collection<int, Team> $teams
 */
#[Fillable(['name', 'email', 'password', 'current_team_id', 'phone', 'avatar_path', 'is_active', 'is_oauth_user', 'last_login_at', 'locale'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasTeams, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_oauth_user' => 'boolean',
            'last_login_at' => 'datetime',
            /* @chisel-2fa */
            'two_factor_confirmed_at' => 'datetime',
            /* @end-chisel-2fa */
        ];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Product, $this> */
    public function ownedProducts(): HasMany
    {
        return $this->hasMany(Product::class, 'owner_id');
    }

    /**
     * @return HasMany<Address, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /**
     * @return HasOne<Wishlist, $this>
     */
    public function wishlist(): HasOne
    {
        return $this->hasOne(Wishlist::class);
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasRole(string $role): bool
    {
        return $this->roles()->where('name', $role)->exists();
    }

    /**
     * @param  array<string>|string  $roles
     */
    public function hasAnyRole(array|string $roles): bool
    {
        return $this->roles()->whereIn('name', (array) $roles)->exists();
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole('admin')) {
            return true;
        }

        $hasDirectPermission = $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('name', $permission))
            ->exists();

        if ($hasDirectPermission) {
            return true;
        }

        $ownerPermission = match ($permission) {
            'products.view' => 'products.view_own',
            'products.manage' => 'products.manage_own',
            'inventory.manage' => 'inventory.manage_own',
            default => null,
        };

        return $ownerPermission !== null && $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('name', $ownerPermission))
            ->exists();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCustomers(Builder $query): Builder
    {
        return $query->whereDoesntHave('roles', fn (Builder $roleQuery) => $roleQuery
            ->whereHas('permissions', fn (Builder $permissionQuery) => $permissionQuery->where('name', 'admin.access')));
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeStaff(Builder $query): Builder
    {
        return $query->whereHas('roles', fn (Builder $roleQuery) => $roleQuery
            ->whereHas('permissions', fn (Builder $permissionQuery) => $permissionQuery->where('name', 'admin.access')));
    }

    public function isStaff(): bool
    {
        return $this->roles()
            ->whereHas('permissions', fn (Builder $permissionQuery) => $permissionQuery->where('name', 'admin.access'))
            ->exists();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function assignRole(Role|string $role): static
    {
        $roleModel = $role instanceof Role
            ? $role
            : app(RoleProvisioner::class)->ensure($role);

        $this->roles()->syncWithoutDetaching([$roleModel->getKey()]);

        return $this;
    }

    public function removeRole(Role|string $role): static
    {
        $roleModel = $role instanceof Role
            ? $role
            : Role::query()->where('name', $role)->first();

        if ($roleModel !== null) {
            $this->roles()->detach($roleModel->getKey());
        }

        return $this;
    }

    /**
     * @param  array<int, Role|string>  $roles
     */
    public function syncRoles(array $roles): static
    {
        $roleIds = [];

        foreach ($roles as $role) {
            $roleIds[] = $role instanceof Role
                ? $role->getKey()
                : app(RoleProvisioner::class)->ensure($role)->getKey();
        }

        $this->roles()->sync($roleIds);

        return $this;
    }
}
