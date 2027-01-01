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
            'locale' => app()->getLocale(),
            'direction' => app()->getLocale() === 'ar' ? 'rtl' : 'ltr',
            'locales' => collect(config('localization.supported', []))->map(fn (array $locale, string $code): array => [
                'code' => $code,
                'label' => $locale['label'],
                'native_label' => $locale['native_label'],
                'direction' => $locale['direction'],
            ])->values()->all(),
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
                'label' => 'nav.overview',
                'items' => [
                    ['title' => 'nav.dashboard', 'href' => '/admin', 'icon' => 'layout-dashboard', 'ability' => 'dashboard.view'],
                    ['title' => 'nav.admin_account', 'href' => '/admin/account', 'icon' => 'users', 'ability' => 'admin.access'],
                    ['title' => 'nav.reports', 'href' => '/admin/reports', 'icon' => 'bar-chart-3', 'ability' => 'reports.view'],
                    ['title' => 'nav.activity_logs', 'href' => '/admin/activity-logs', 'icon' => 'history', 'ability' => 'activity.view'],
                ],
            ],
            [
                'label' => 'nav.sales',
                'items' => [
                    ['title' => 'nav.orders', 'href' => '/admin/orders', 'icon' => 'shopping-bag', 'ability' => 'orders.view'],
                    ['title' => 'nav.customers', 'href' => '/admin/customers', 'icon' => 'users', 'ability' => 'customers.view'],
                ],
            ],
            [
                'label' => 'nav.catalog',
                'items' => [
                    ['title' => 'nav.products', 'href' => '/admin/products', 'icon' => 'boxes', 'ability' => 'products.view'],
                    ['title' => 'nav.cards', 'href' => '/admin/cards', 'icon' => 'library-big', 'ability' => 'cards.manage'],
                    ['title' => 'nav.card_sets', 'href' => '/admin/card-sets', 'icon' => 'layers', 'ability' => 'cards.manage'],
                    ['title' => 'nav.categories', 'href' => '/admin/categories', 'icon' => 'tags', 'ability' => 'cards.manage'],
                    ['title' => 'nav.reference_data', 'href' => '/admin/archetypes', 'icon' => 'languages', 'ability' => 'cards.manage'],
                    ['title' => 'nav.import_history', 'href' => '/admin/imports', 'icon' => 'file-spreadsheet', 'ability' => 'products.manage'],
                ],
            ],
            [
                'label' => 'nav.marketing',
                'items' => [
                    ['title' => 'nav.coupons', 'href' => '/admin/coupons', 'icon' => 'ticket-percent', 'ability' => 'marketing.manage'],
                    ['title' => 'nav.banners', 'href' => '/admin/banners', 'icon' => 'image', 'ability' => 'marketing.manage'],
                    ['title' => 'nav.homepage_sections', 'href' => '/admin/homepage-sections', 'icon' => 'layout-template', 'ability' => 'marketing.manage'],
                ],
            ],
            [
                'label' => 'nav.content',
                'items' => [
                    ['title' => 'nav.pages', 'href' => '/admin/pages', 'icon' => 'file-text', 'ability' => 'content.manage'],
                    ['title' => 'nav.contact_messages', 'href' => '/admin/contact-messages', 'icon' => 'mail', 'ability' => 'content.manage'],
                ],
            ],
            [
                'label' => 'nav.configuration',
                'items' => [
                    ['title' => 'nav.store_settings', 'href' => '/admin/settings', 'icon' => 'settings', 'ability' => 'settings.view_any'],
                    ['title' => 'nav.payment_methods', 'href' => '/admin/payment-methods', 'icon' => 'credit-card', 'ability' => 'settings.manage'],
                    ['title' => 'nav.shipping_methods', 'href' => '/admin/shipping-methods', 'icon' => 'truck', 'ability' => 'shipping.manage'],
                ],
            ],
            [
                'label' => 'nav.access_control',
                'items' => [
                    ['title' => 'nav.users', 'href' => '/admin/users', 'icon' => 'shield-check', 'ability' => 'users.manage'],
                    ['title' => 'nav.roles', 'href' => '/admin/roles', 'icon' => 'key-round', 'ability' => 'roles.manage'],
                ],
            ],
        ];

        $visible = [];

        foreach ($groups as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                if ($user->can($item['ability'])) {
                    $items[] = [
                        'title' => __($item['title']),
                        'href' => $item['href'],
                        'icon' => $item['icon'],
                    ];
                }
            }

            if ($items !== []) {
                $visible[] = [
                    'label' => __($group['label']),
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
            'default_locale' => (string) ($values['store.default_locale'] ?? config('localization.default', 'en')),
            'currency' => [
                'code' => (string) ($values['currency.code'] ?? 'DZD'),
                'symbol' => (string) ($values['currency.symbol'] ?? 'DA'),
                'locale' => match (app()->getLocale()) { 'en' => 'en-DZ', 'fr' => 'fr-DZ', 'ar' => 'ar-DZ', default => (string) ($values['currency.locale'] ?? 'en-DZ') },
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
