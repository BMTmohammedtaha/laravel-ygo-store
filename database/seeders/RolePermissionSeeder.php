<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'admin.access', 'label' => 'Access admin panel', 'group' => 'access'],
            ['name' => 'products.view', 'label' => 'View products', 'group' => 'products'],
            ['name' => 'products.manage', 'label' => 'Manage products', 'group' => 'products'],
            ['name' => 'inventory.manage', 'label' => 'Manage inventory', 'group' => 'products'],
            ['name' => 'cards.manage', 'label' => 'Manage cards', 'group' => 'products'],
            ['name' => 'orders.view', 'label' => 'View orders', 'group' => 'orders'],
            ['name' => 'orders.manage', 'label' => 'Manage orders', 'group' => 'orders'],
            ['name' => 'customers.view', 'label' => 'View customers', 'group' => 'customers'],
            ['name' => 'settings.manage', 'label' => 'Manage store settings', 'group' => 'settings'],
        ];

        $permissionModels = collect($permissions)->map(
            fn (array $permission): Permission => Permission::query()->updateOrCreate(
                ['name' => $permission['name']],
                ['label' => $permission['label'], 'group' => $permission['group']],
            ),
        );

        $admin = Role::query()->updateOrCreate(
            ['name' => 'admin'],
            ['label' => 'Administrator', 'description' => 'Full access to the admin panel.', 'is_system' => true],
        );
        $admin->permissions()->sync($permissionModels->pluck('id')->all());

        Role::query()->updateOrCreate(
            ['name' => 'customer'],
            ['label' => 'Customer', 'description' => 'Storefront customer.', 'is_system' => true],
        );
    }
}
