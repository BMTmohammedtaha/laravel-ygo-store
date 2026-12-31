<?php

namespace App\Http\Middleware;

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
        ];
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
                'code' => (string) ($values['currency.code'] ?? 'USD'),
                'symbol' => (string) ($values['currency.symbol'] ?? '$'),
                'locale' => (string) ($values['currency.locale'] ?? 'en_US'),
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
