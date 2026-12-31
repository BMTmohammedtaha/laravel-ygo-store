<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShippingMethodRequest;
use App\Models\ShippingMethod;
use App\Services\ActivityLogger;
use App\Services\Content\StoreSettingService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ShippingMethodController extends Controller
{
    public function index(StoreSettingService $settings): Response
    {
        $currency = (string) $settings->get('currency.code', 'USD');

        $methods = ShippingMethod::query()
            ->withCount('orders')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (ShippingMethod $method): array => [
                'id' => $method->id,
                'name' => $method->name,
                'code' => $method->code,
                'description' => $method->description,
                'rate_cents' => $method->rate_cents,
                'rate_formatted' => Money::format($method->rate_cents, $currency),
                'free_over_cents' => $method->free_over_cents,
                'free_over_formatted' => $method->free_over_cents !== null
                    ? Money::format($method->free_over_cents, $currency)
                    : null,
                'is_active' => $method->is_active,
                'sort_order' => $method->sort_order,
                'orders_count' => (int) $method->getAttribute('orders_count'),
            ])
            ->all();

        return Inertia::render('admin/shipping-methods/index', [
            'methods' => $methods,
        ]);
    }

    public function create(StoreSettingService $settings): Response
    {
        return Inertia::render('admin/shipping-methods/form', [
            'mode' => 'create',
            'method' => null,
            'currency' => (string) $settings->get('currency.code', 'USD'),
        ]);
    }

    public function store(ShippingMethodRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $method = ShippingMethod::query()->create($request->shippingPayload());

        $activity->log('shipping_method.created', 'Shipping method '.$method->name.' created', $method, [
            'code' => $method->code,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Shipping method created.']);

        return to_route('admin.shipping-methods.index');
    }

    public function edit(ShippingMethod $shippingMethod, StoreSettingService $settings): Response
    {
        return Inertia::render('admin/shipping-methods/form', [
            'mode' => 'edit',
            'method' => [
                'id' => $shippingMethod->id,
                'name' => $shippingMethod->name,
                'code' => $shippingMethod->code,
                'description' => $shippingMethod->description,
                'rate_input' => Money::toMajor($shippingMethod->rate_cents),
                'free_over_input' => $shippingMethod->free_over_cents !== null
                    ? Money::toMajor($shippingMethod->free_over_cents)
                    : '',
                'is_active' => $shippingMethod->is_active,
                'sort_order' => $shippingMethod->sort_order,
            ],
            'currency' => (string) $settings->get('currency.code', 'USD'),
        ]);
    }

    public function update(ShippingMethodRequest $request, ShippingMethod $shippingMethod, ActivityLogger $activity): RedirectResponse
    {
        $shippingMethod->update($request->shippingPayload());

        $activity->log('shipping_method.updated', 'Shipping method '.$shippingMethod->name.' updated', $shippingMethod, [
            'code' => $shippingMethod->code,
            'is_active' => $shippingMethod->is_active,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Shipping method updated.']);

        return to_route('admin.shipping-methods.index');
    }

    public function destroy(ShippingMethod $shippingMethod, ActivityLogger $activity): RedirectResponse
    {
        $name = $shippingMethod->name;
        $code = $shippingMethod->code;
        $shippingMethod->delete();

        $activity->log('shipping_method.deleted', 'Shipping method '.$name.' deleted', null, [
            'code' => $code,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Shipping method deleted.']);

        return to_route('admin.shipping-methods.index');
    }
}
