<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wilaya;
use App\Services\ActivityLogger;
use App\Services\Content\StoreSettingService;
use App\Services\Shipping\ZRExpressClient;
use App\Services\Shipping\ZRExpressCredentials;
use App\Services\Shipping\ZRExpressTerritorySync;
use App\Support\Money;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class SettingsController extends Controller
{
    /** @var list<string> */
    private const GROUPS = ['general', 'currency', 'tax', 'checkout', 'notifications', 'payments', 'shipping', 'zr_express'];

    public function edit(Request $request, StoreSettingService $settings, ZRExpressCredentials $zrCredentials): Response
    {
        $allowedGroups = $this->allowedGroups();
        abort_if($allowedGroups === [], 403);

        $requestedTab = $request->query('group');
        $activeGroup = is_string($requestedTab) && in_array($requestedTab, $allowedGroups, true)
            ? $requestedTab
            : $allowedGroups[0];

        $all = $settings->all();

        $values = [];
        if (in_array('general', $allowedGroups, true)) {
            $values['general'] = [
                'store_name' => (string) ($all['store.name'] ?? ''),
                'store_email' => (string) ($all['store.email'] ?? ''),
                'store_phone' => (string) ($all['store.phone'] ?? ''),
                'store_address' => (string) ($all['store.address'] ?? ''),
                'store_contact_recipient' => (string) ($all['store.contact_recipient'] ?? ''),
                'inventory_low_stock_threshold' => (int) ($all['inventory.low_stock_threshold'] ?? 3),
                'default_locale' => (string) ($all['store.default_locale'] ?? 'en'),
            ];
        }
        if (in_array('currency', $allowedGroups, true)) {
            $values['currency'] = [
                'currency_code' => (string) ($all['currency.code'] ?? 'DZD'),
                'currency_symbol' => (string) ($all['currency.symbol'] ?? 'DA'),
                'currency_locale' => (string) ($all['currency.locale'] ?? 'fr_DZ'),
            ];
        }
        if (in_array('tax', $allowedGroups, true)) {
            $values['tax'] = [
                'tax_enabled' => (bool) ($all['tax.enabled'] ?? false),
                'tax_rate_percent' => Money::bpsToPercent((int) ($all['tax.rate_bps'] ?? 0)),
                'tax_prices_include_tax' => (bool) ($all['tax.prices_include_tax'] ?? false),
                'tax_apply_to_shipping' => (bool) ($all['tax.apply_to_shipping'] ?? false),
            ];
        }
        if (in_array('checkout', $allowedGroups, true)) {
            $values['checkout'] = [
                'orders_unpaid_expiry_hours' => (int) ($all['orders.unpaid_expiry_hours'] ?? 48),
            ];
        }
        if (in_array('notifications', $allowedGroups, true)) {
            $values['notifications'] = [
                'notifications_admin_email' => (string) ($all['notifications.admin_email'] ?? ''),
                'notifications_low_stock_enabled' => (bool) ($all['notifications.low_stock_enabled'] ?? true),
            ];
        }
        if (in_array('payments', $allowedGroups, true)) {
            $values['payments'] = [
                'payments_manual_instructions' => (string) ($all['payments.manual.instructions'] ?? ''),
            ];
        }
        if (in_array('shipping', $allowedGroups, true)) {
            $values['shipping'] = [
                'free_wilaya_ids' => implode(',', array_map('strval', $all['shipping.free_wilaya_ids'] ?? [])),
                'store_wilaya_id' => $all['shipping.store_wilaya_id'] ?? null,
                'wilayas' => Wilaya::query()->orderBy('code')->get(['id', 'code', 'name_fr'])->map(fn ($wilaya): array => ['id' => $wilaya->id, 'label' => $wilaya->code.' — '.$wilaya->name_fr])->all(),
            ];
        }
        if (in_array('zr_express', $allowedGroups, true)) {
            $values['zr_express'] = ['configured' => $zrCredentials->configured()];
        }

        return Inertia::render('admin/settings/edit', [
            'allowed_groups' => $allowedGroups,
            'active_group' => $activeGroup,
            'values' => $values,
            'can_manage_payment_methods' => Gate::allows('settings.manage'),
            'can_manage_settings' => Gate::allows('settings.manage'),
        ]);
    }

    public function update(Request $request, StoreSettingService $settings, ActivityLogger $activity): RedirectResponse
    {
        $groupInput = $request->validate([
            'group' => ['required', Rule::in(self::GROUPS)],
        ]);
        $group = (string) $groupInput['group'];

        $this->authorizeGroup($group);

        $updates = match ($group) {
            'general' => $this->validateGeneral($request),
            'currency' => $this->validateCurrency($request),
            'tax' => $this->validateTax($request),
            'checkout' => $this->validateCheckout($request),
            'notifications' => $this->validateNotifications($request),
            'payments' => $this->validatePayments($request),
            'shipping' => $this->validateShipping($request),
            'zr_express' => $this->validateZRExpress($request),
            default => abort(422),
        };

        $previous = $settings->all();
        $changedKeys = [];

        foreach ($updates as $key => $value) {
            if (! array_key_exists($key, $previous) || $previous[$key] !== $value) {
                $changedKeys[] = $key;
            }
        }

        $settings->setMany($updates);

        if ($changedKeys !== []) {
            $activity->log(
                'settings.updated',
                'Store settings updated ('.$group.')',
                null,
                [
                    'group' => $group,
                    'changed_keys' => $changedKeys,
                ],
            );
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Settings saved.']);

        return to_route('admin.settings.edit', ['group' => $group]);
    }

    public function verifyZRExpress(ZRExpressClient $client): RedirectResponse
    {
        abort_unless(Gate::allows('settings.manage'), 403);

        if (! $client->verifyCredentials()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'ZR Express rejected the configured credentials.']);

            return to_route('admin.settings.edit', ['group' => 'zr_express']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ZR Express credentials verified.']);

        return to_route('admin.settings.edit', ['group' => 'zr_express']);
    }

    public function syncZRExpressTerritories(ZRExpressTerritorySync $sync): RedirectResponse
    {
        abort_unless(Gate::allows('settings.manage'), 403);
        $result = $sync->sync();
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "ZR Express destinations synced: {$result['matched']} matched; {$result['unavailable']} unavailable.",
        ]);

        return to_route('admin.settings.edit', ['group' => 'zr_express']);
    }

    /** @return list<string> */
    private function allowedGroups(): array
    {
        $groups = [];

        if (Gate::allows('settings.manage')) {
            array_push($groups, 'general', 'currency');
        }

        if (Gate::allows('tax.manage')) {
            $groups[] = 'tax';
        }

        if (Gate::allows('settings.manage')) {
            array_push($groups, 'checkout', 'notifications', 'payments', 'shipping', 'zr_express');
        }

        return $groups;
    }

    private function authorizeGroup(string $group): void
    {
        if ($group === 'tax') {
            abort_unless(Gate::allows('tax.manage'), 403);

            return;
        }

        abort_unless(Gate::allows('settings.manage'), 403);
    }

    /** @return array<string, mixed> */
    private function validateGeneral(Request $request): array
    {
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:120'],
            'store_email' => ['required', 'email', 'max:255'],
            'store_phone' => ['nullable', 'string', 'max:50'],
            'store_address' => ['nullable', 'string', 'max:500'],
            'store_contact_recipient' => ['nullable', 'email', 'max:255'],
            'inventory_low_stock_threshold' => ['required', 'integer', 'between:0,10000'],
            'default_locale' => ['required', Rule::in(array_keys((array) config('localization.supported', [])))],
        ]);

        return [
            'store.name' => trim((string) $data['store_name']),
            'store.email' => trim((string) $data['store_email']),
            'store.phone' => trim((string) ($data['store_phone'] ?? '')),
            'store.address' => trim((string) ($data['store_address'] ?? '')),
            'store.contact_recipient' => trim((string) ($data['store_contact_recipient'] ?? '')),
            'inventory.low_stock_threshold' => (int) $data['inventory_low_stock_threshold'],
            'store.default_locale' => (string) $data['default_locale'],
        ];
    }

    /** @return array<string, mixed> */
    private function validateCurrency(Request $request): array
    {
        $data = $request->validate([
            'currency_code' => ['required', 'string', 'size:3', 'alpha'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'currency_locale' => ['required', 'string', 'max:20', 'regex:/^[a-zA-Z]{2,3}([_-][a-zA-Z0-9]{2,4})*$/'],
        ]);

        return [
            'currency.code' => strtoupper(trim((string) $data['currency_code'])),
            'currency.symbol' => trim((string) $data['currency_symbol']),
            'currency.locale' => trim((string) $data['currency_locale']),
        ];
    }

    /** @return array<string, mixed> */
    private function validateTax(Request $request): array
    {
        $data = $request->validate([
            'tax_enabled' => ['required', 'boolean'],
            'tax_rate_percent' => [
                'required',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) && ! is_numeric($value)) {
                        $fail('Enter a valid tax rate percentage.');

                        return;
                    }
                    try {
                        Money::percentToBps(trim((string) $value));
                    } catch (InvalidArgumentException) {
                        $fail('Tax rate must be between 0 and 100 with up to 2 decimal places.');
                    }
                },
            ],
            'tax_prices_include_tax' => ['required', 'boolean'],
            'tax_apply_to_shipping' => ['required', 'boolean'],
        ]);

        return [
            'tax.enabled' => (bool) $data['tax_enabled'],
            'tax.rate_bps' => Money::percentToBps(trim((string) $data['tax_rate_percent'])),
            'tax.prices_include_tax' => (bool) $data['tax_prices_include_tax'],
            'tax.apply_to_shipping' => (bool) $data['tax_apply_to_shipping'],
        ];
    }

    /** @return array<string, mixed> */
    private function validateCheckout(Request $request): array
    {
        $data = $request->validate([
            'orders_unpaid_expiry_hours' => ['required', 'integer', 'between:1,720'],
        ]);

        return [
            'orders.unpaid_expiry_hours' => (int) $data['orders_unpaid_expiry_hours'],
        ];
    }

    /** @return array<string, mixed> */
    private function validateNotifications(Request $request): array
    {
        $data = $request->validate([
            'notifications_admin_email' => ['nullable', 'email', 'max:255'],
            'notifications_low_stock_enabled' => ['required', 'boolean'],
        ]);

        return [
            'notifications.admin_email' => trim((string) ($data['notifications_admin_email'] ?? '')),
            'notifications.low_stock_enabled' => (bool) $data['notifications_low_stock_enabled'],
        ];
    }

    /** @return array<string, mixed> */
    private function validatePayments(Request $request): array
    {
        $data = $request->validate([
            'payments_manual_instructions' => ['nullable', 'string', 'max:2000'],
        ]);

        return [
            'payments.manual.instructions' => trim((string) ($data['payments_manual_instructions'] ?? '')),
        ];
    }

    /** @return array<string, mixed> */
    private function validateShipping(Request $request): array
    {
        $data = $request->validate([
            'free_wilaya_ids' => ['nullable', 'string', 'max:1000'],
            'store_wilaya_id' => ['nullable', 'integer', Rule::exists('wilayas', 'id')],
        ]);
        $ids = collect(explode(',', (string) ($data['free_wilaya_ids'] ?? '')))
            ->map(fn (string $id): int => (int) trim($id))->filter(fn (int $id): bool => $id > 0)->unique()->values()->all();
        $validCount = Wilaya::query()->whereIn('id', $ids)->count();
        if ($validCount !== count($ids)) {
            throw ValidationException::withMessages(['free_wilaya_ids' => 'Choose valid wilaya IDs separated by commas.']);
        }

        return ['shipping.free_wilaya_ids' => $ids, 'shipping.store_wilaya_id' => isset($data['store_wilaya_id']) ? (int) $data['store_wilaya_id'] : null];
    }

    /** @return array<string, mixed> */
    private function validateZRExpress(Request $request): array
    {
        $data = $request->validate([
            'zr_express_api_key' => ['nullable', 'string', 'max:500'],
            'zr_express_tenant_id' => ['nullable', 'uuid'],
            'zr_express_clear_credentials' => ['sometimes', 'boolean'],
        ]);

        $clear = (bool) ($data['zr_express_clear_credentials'] ?? false);

        return app(ZRExpressCredentials::class)->updates([
            'api_key' => $data['zr_express_api_key'] ?? null,
            'tenant_id' => $data['zr_express_tenant_id'] ?? null,
        ], $clear);
    }
}
