<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Services\Content\StoreSettingService;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaymentMethodController extends Controller
{
    public function index(PaymentGatewayManager $gateways, StoreSettingService $settings): Response
    {
        $enabledKeys = $gateways->enabledKeys();
        $manualInstructions = (string) $settings->get('payments.manual.instructions', '');

        $methods = array_map(fn ($gateway): array => [
            'key' => $gateway->key(),
            'name' => $gateway->name(),
            'enabled' => in_array($gateway->key(), $enabledKeys, true),
            'configurable_instructions' => $gateway->key() === 'manual',
            'description' => $gateway->key() === 'manual'
                ? 'Customer places order and follows bank transfer or manual instructions.'
                : 'Customer pays in cash when the order is delivered.',
        ], $gateways->known());

        return Inertia::render('admin/payment-methods/index', [
            'methods' => $methods,
            'enabled_methods' => $enabledKeys,
            'manual_instructions' => $manualInstructions,
        ]);
    }

    public function update(
        Request $request,
        PaymentGatewayManager $gateways,
        StoreSettingService $settings,
        ActivityLogger $activity,
    ): RedirectResponse {
        $knownKeys = $gateways->knownKeys();

        $data = $request->validate([
            'enabled_methods' => ['required', 'array', 'min:1'],
            'enabled_methods.*' => ['required', 'string', 'distinct', Rule::in($knownKeys)],
            'manual_instructions' => ['nullable', 'string', 'max:2000'],
        ], [
            'enabled_methods.min' => 'Enable at least one payment method.',
            'enabled_methods.required' => 'Enable at least one payment method.',
        ]);

        $nextEnabled = array_values(array_map('strval', $data['enabled_methods']));
        $nextInstructions = trim((string) ($data['manual_instructions'] ?? ''));

        $previousEnabled = $settings->get('payments.enabled_methods', $knownKeys);
        $previousInstructions = (string) $settings->get('payments.manual.instructions', '');

        $changedKeys = [];
        if ($previousEnabled !== $nextEnabled) {
            $changedKeys[] = 'payments.enabled_methods';
        }
        if ($previousInstructions !== $nextInstructions) {
            $changedKeys[] = 'payments.manual.instructions';
        }

        $settings->setMany([
            'payments.enabled_methods' => $nextEnabled,
            'payments.manual.instructions' => $nextInstructions,
        ]);

        if ($changedKeys !== []) {
            $activity->log('settings.updated', 'Payment methods updated', null, [
                'group' => 'payments',
                'changed_keys' => $changedKeys,
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Payment methods updated.']);

        return to_route('admin.payment-methods.index');
    }
}
