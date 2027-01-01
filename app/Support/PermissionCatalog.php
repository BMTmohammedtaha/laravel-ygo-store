<?php

namespace App\Support;

final class PermissionCatalog
{
    /**
     * @return array<string, array{label: string, group: string}>
     */
    public static function all(): array
    {
        return [
            'admin.access' => ['label' => 'Access admin panel', 'group' => 'access'],
            'dashboard.view' => ['label' => 'View admin dashboard', 'group' => 'dashboard'],
            'products.view' => ['label' => 'View products', 'group' => 'products'],
            'products.manage' => ['label' => 'Manage products', 'group' => 'products'],
            'inventory.manage' => ['label' => 'Manage inventory', 'group' => 'products'],
            'products.view_own' => ['label' => 'View own products', 'group' => 'products'],
            'products.manage_own' => ['label' => 'Manage own products', 'group' => 'products'],
            'inventory.manage_own' => ['label' => 'Manage inventory for own products', 'group' => 'products'],
            'owner_notifications.view' => ['label' => 'View own product purchase notifications', 'group' => 'dashboard'],
            'cards.manage' => ['label' => 'Manage cards', 'group' => 'products'],
            'products.bulk_create' => ['label' => 'Bulk create products', 'group' => 'products'],
            'orders.create' => ['label' => 'Create orders', 'group' => 'orders'],
            'orders.view' => ['label' => 'View orders', 'group' => 'orders'],
            'orders.manage' => ['label' => 'Manage orders', 'group' => 'orders'],
            'orders.refund' => ['label' => 'Refund orders', 'group' => 'orders'],
            'customers.view' => ['label' => 'View customers', 'group' => 'customers'],
            'customers.manage' => ['label' => 'Manage customers', 'group' => 'customers'],
            'marketing.manage' => ['label' => 'Manage marketing', 'group' => 'marketing'],
            'content.manage' => ['label' => 'Manage store content', 'group' => 'content'],
            'shipping.manage' => ['label' => 'Manage shipping', 'group' => 'settings'],
            'tax.manage' => ['label' => 'Manage tax settings', 'group' => 'settings'],
            'settings.manage' => ['label' => 'Manage store settings', 'group' => 'settings'],
            'users.manage' => ['label' => 'Manage users', 'group' => 'users'],
            'roles.manage' => ['label' => 'Manage roles', 'group' => 'users'],
            'reports.view' => ['label' => 'View reports', 'group' => 'reports'],
            'activity.view' => ['label' => 'View activity log', 'group' => 'reports'],
        ];
    }

    public static function contains(string $permission): bool
    {
        return array_key_exists($permission, self::all());
    }
}
