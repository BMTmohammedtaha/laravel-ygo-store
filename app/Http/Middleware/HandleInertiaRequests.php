<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Content\StoreSettingService;
use App\Support\PermissionCatalog;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Throwable;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'permissions' => $user === null ? [] : collect(PermissionCatalog::all())
                    ->map(fn (array $definition, string $permission): bool => $user->can($permission))
                    ->all(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'currentTeam' => fn () => $user?->currentTeam ? $user->toUserTeam($user->currentTeam) : null,
            'teams' => fn () => $user?->toUserTeams(includeCurrent: true) ?? [],
            'store' => fn () => $this->storeProps(),
            'adminNav' => fn () => $request->is('admin', 'admin/*') && $user !== null
                ? $this->adminNav($user)
                : [],
        ];
    }

    /**
     * @return list<array{label: string, items: list<array{title: string, href: string, icon: string}>}>
     */
    private function adminNav(User $user): array
    {
        $groups = [
            [
                'label' => 'Overview',
                'items' => [
                    ['title' => 'Dashboard', 'href' => '/admin', 'icon' => 'layout-dashboard', 'ability' => 'dashboard.view'],
                    ['title' => 'Admin account', 'href' => '/admin/account', 'icon' => 'users', 'ability' => 'admin.access'],
                    ['title' => 'Reports', 'href' => '/admin/reports', 'icon' => 'bar-chart-3', 'ability' => 'reports.view'],
                    ['title' => 'Activity logs', 'href' => '/admin/activity-logs', 'icon' => 'history', 'ability' => 'activity.view'],
                ],
            ],
            [
                'label' => 'Sales',
                'items' => [
                    ['title' => 'Orders', 'href' => '/admin/orders', 'icon' => 'shopping-bag', 'ability' => 'orders.view'],
                    ['title' => 'Customers', 'href' => '/admin/customers', 'icon' => 'users', 'ability' => 'customers.view'],
                ],
            ],
            [
                'label' => 'Catalog',
                'items' => [
                    ['title' => 'Products', 'href' => '/admin/products', 'icon' => 'boxes', 'ability' => 'products.view'],
                    ['title' => 'Cards', 'href' => '/admin/cards', 'icon' => 'library-big', 'ability' => 'cards.manage'],
                    ['title' => 'Card sets', 'href' => '/admin/card-sets', 'icon' => 'layers', 'ability' => 'cards.manage'],
                    ['title' => 'Categories', 'href' => '/admin/categories', 'icon' => 'tags', 'ability' => 'cards.manage'],
                    ['title' => 'Reference data', 'href' => '/admin/archetypes', 'icon' => 'languages', 'ability' => 'cards.manage'],
                    ['title' => 'Import history', 'href' => '/admin/imports', 'icon' => 'file-spreadsheet', 'ability' => 'products.manage'],
                ],
            ],
            [
                'label' => 'Marketing',
                'items' => [
                    ['title' => 'Coupons', 'href' => '/admin/coupons', 'icon' => 'ticket-percent', 'ability' => 'marketing.manage'],
                    ['title' => 'Banners', 'href' => '/admin/banners', 'icon' => 'image', 'ability' => 'marketing.manage'],
                    ['title' => 'Homepage sections', 'href' => '/admin/homepage-sections', 'icon' => 'layout-template', 'ability' => 'marketing.manage'],
                ],
            ],
            [
                'label' => 'Content',
                'items' => [
                    ['title' => 'Pages', 'href' => '/admin/pages', 'icon' => 'file-text', 'ability' => 'content.manage'],
                    ['title' => 'Contact messages', 'href' => '/admin/contact-messages', 'icon' => 'mail', 'ability' => 'content.manage'],
                ],
            ],
            [
                'label' => 'Configuration',
                'items' => [
                    ['title' => 'Store settings', 'href' => '/admin/settings', 'icon' => 'settings', 'ability' => 'settings.view_any'],
                    ['title' => 'Payment methods', 'href' => '/admin/payment-methods', 'icon' => 'credit-card', 'ability' => 'settings.manage'],
                    ['title' => 'Shipping methods', 'href' => '/admin/shipping-methods', 'icon' => 'truck', 'ability' => 'shipping.manage'],
                ],
            ],
            [
                'label' => 'Access control',
                'items' => [
                    ['title' => 'Users', 'href' => '/admin/users', 'icon' => 'shield-check', 'ability' => 'users.manage'],
                    ['title' => 'Roles', 'href' => '/admin/roles', 'icon' => 'key-round', 'ability' => 'roles.manage'],
                ],
            ],
        ];

        $visible = [];

        foreach ($groups as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                if ($user->can($item['ability'])) {
                    $items[] = [
                        'title' => $item['title'],
                        'href' => $item['href'],
                        'icon' => $item['icon'],
                    ];
                }
            }

            if ($items !== []) {
                $visible[] = [
                    'label' => $group['label'],
                    'items' => $items,
                ];
            }
        }

        return $visible;
    }

    /**
     * @return array<string, mixed>
     */
    private function storeProps(): array
    {
        $service = app(StoreSettingService::class);

        try {
            return $this->presentStore($service->all());
        } catch (Throwable) {
            $defaults = [];
            foreach ($service->defaults() as $key => $definition) {
                $defaults[$key] = $definition['value'];
            }

            return $this->presentStore($defaults);
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function presentStore(array $values): array
    {
        return [
            'name' => (string) ($values['store.name'] ?? ''),
            'email' => (string) ($values['store.email'] ?? ''),
            'phone' => (string) ($values['store.phone'] ?? ''),
            'address' => (string) ($values['store.address'] ?? ''),
            'contact_recipient' => (string) ($values['store.contact_recipient'] ?? ''),
            'currency' => [
                'code' => (string) ($values['currency.code'] ?? 'DZD'),
                'symbol' => (string) ($values['currency.symbol'] ?? 'DA'),
                'locale' => (string) ($values['currency.locale'] ?? 'fr_DZ'),
            ],
            'tax' => [
                'enabled' => (bool) ($values['tax.enabled'] ?? false),
                'rate_bps' => (int) ($values['tax.rate_bps'] ?? 0),
                'prices_include_tax' => (bool) ($values['tax.prices_include_tax'] ?? false),
                'apply_to_shipping' => (bool) ($values['tax.apply_to_shipping'] ?? false),
            ],
        ];
    }
}
