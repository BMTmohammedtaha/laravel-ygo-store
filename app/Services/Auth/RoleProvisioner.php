<?php

namespace App\Services\Auth;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Support\Str;

class RoleProvisioner
{
    public function ensure(string $name): Role
    {
        $systemRole = in_array($name, [Role::ADMIN, Role::CUSTOMER, Role::PRODUCT_OWNER], true);

        $roleLabel = match ($name) {
            Role::ADMIN => 'Administrator',
            Role::CUSTOMER => 'Customer',
            Role::PRODUCT_OWNER => 'Product Owner',
            default => Str::of($name)->replace(['-', '_'], ' ')->title()->toString(),
        };

        $role = Role::query()->firstOrCreate(
            ['name' => $name],
            [
                'label' => $roleLabel,
                'description' => null,
                'is_system' => $systemRole,
            ],
        );

        if ($systemRole) {
            $role->forceFill([
                'label' => $roleLabel,
                'description' => $name === Role::ADMIN ? 'Full access to the admin panel.' : 'Storefront customer.',
                'is_system' => true,
            ])->save();
        }

        if ($name === Role::ADMIN) {
            $permissionIds = [];

            foreach (PermissionCatalog::all() as $permissionName => $definition) {
                $permissionIds[] = Permission::query()->updateOrCreate(
                    ['name' => $permissionName],
                    $definition,
                )->getKey();
            }

            $role->permissions()->sync($permissionIds);
        } elseif ($name === Role::CUSTOMER) {
            $role->permissions()->sync([]);
        } elseif ($name === Role::PRODUCT_OWNER) {
            $permissionIds = [];
            foreach (['admin.access', 'dashboard.view', 'products.view_own', 'products.manage_own', 'inventory.manage_own', 'owner_notifications.view'] as $permissionName) {
                $permissionIds[] = Permission::query()->updateOrCreate(
                    ['name' => $permissionName],
                    PermissionCatalog::all()[$permissionName],
                )->getKey();
            }
            $role->forceFill([
                'label' => 'Product Owner',
                'description' => 'Manage assigned products and receive purchase notifications for those products.',
                'is_system' => true,
            ])->save();
            $role->permissions()->sync($permissionIds);
        }

        return $role;
    }
}
