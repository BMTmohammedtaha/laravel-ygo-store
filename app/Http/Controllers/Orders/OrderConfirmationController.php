<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentGatewayManager;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderConfirmationController extends Controller
{
    public function __construct(private readonly PaymentGatewayManager $gateways) {}

    public function show(Request $request, Order $order): Response
    {
        Gate::authorize('view', $order);

        $order->load(['items', 'addresses', 'payments', 'shipments']);
        $payment = $order->payments->sortByDesc('id')->first();
        $gateway = $payment !== null && is_string($payment->gateway)
            ? $this->gateways->find($payment->gateway)
            : null;
        $instructions = $gateway?->instructions($order);
        $currency = $order->currency;

        $orderPayload = [
            'id' => $order->id,
            'ulid' => $order->ulid,
            'order_number' => $order->order_number,
            'email' => $order->email,
            'phone' => $order->phone,
            'status' => $order->status->value,
            'payment_status' => $order->payment_status->value,
            'currency' => $currency,
            'subtotal_cents' => $order->subtotal_cents,
            'discount_total_cents' => $order->discount_total_cents,
            'shipping_total_cents' => $order->shipping_total_cents,
            'tax_total_cents' => $order->tax_total_cents,
            'grand_total_cents' => $order->grand_total_cents,
            'subtotal_formatted' => Money::format($order->subtotal_cents, $currency),
            'discount_total_formatted' => Money::format($order->discount_total_cents, $currency),
            'shipping_total_formatted' => Money::format($order->shipping_total_cents, $currency),
            'tax_total_formatted' => Money::format($order->tax_total_cents, $currency),
            'grand_total_formatted' => Money::format($order->grand_total_cents, $currency),
            'coupon_code' => $order->coupon_code,
            'shipping_method_name' => $order->shipping_method_name,
            'customer_note' => $order->customer_note,
            'placed_at' => $order->placed_at?->toIso8601String(),
            'confirmed_at' => $order->confirmed_at?->toIso8601String(),
            'shipped_at' => $order->shipped_at?->toIso8601String(),
            'delivered_at' => $order->delivered_at?->toIso8601String(),
            'payment_instructions' => $instructions,
            'items' => $order->items->map(fn ($item): array => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $item->product_name,
                'product_name' => $item->product_name,
                'product_slug' => $item->product_slug,
                'sku' => $item->sku,
                'product_type' => $item->product_type->value,
                'quantity' => $item->quantity,
                'unit_price_cents' => $item->unit_price_cents,
                'line_total_cents' => $item->line_total_cents,
                'unit_price_formatted' => Money::format($item->unit_price_cents, $currency),
                'line_total_formatted' => Money::format($item->line_total_cents, $currency),
                'product_snapshot' => $item->product_snapshot,
            ])->all(),
            'addresses' => $order->addresses->map(fn ($address): array => [
                'id' => $address->id,
                'type' => $address->type->value,
                'first_name' => $address->first_name,
                'last_name' => $address->last_name,
                'company' => $address->company,
                'phone' => $address->phone,
                'line_1' => $address->line_1,
                'line_2' => $address->line_2,
                'city' => $address->city,
                'state' => $address->state,
                'postal_code' => $address->postal_code,
                'country' => $address->country,
            ])->all(),
            'payments' => $order->payments->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'method' => $payment->method->value,
                'gateway' => $payment->gateway,
                'status' => $payment->status->value,
                'amount_cents' => $payment->amount_cents,
                'refunded_amount_cents' => $payment->refunded_amount_cents,
                'currency' => $payment->currency,
                'amount_formatted' => Money::format($payment->amount_cents, $payment->currency),
            ])->all(),
            'shipments' => $order->shipments->map(fn ($shipment): array => [
                'id' => $shipment->id,
                'carrier' => $shipment->carrier,
                'service' => $shipment->service,
                'tracking_number' => $shipment->tracking_number,
                'tracking_url' => $shipment->tracking_url,
                'status' => $shipment->status->value,
                'shipped_at' => $shipment->shipped_at?->toIso8601String(),
                'delivered_at' => $shipment->delivered_at?->toIso8601String(),
            ])->all(),
        ];

        return Inertia::render('orders/confirmation', [
            'order' => $orderPayload,
            'payment_instructions' => $instructions,
            'meta' => [
                'title' => 'Order '.$order->order_number,
                'description' => 'Your order confirmation.',
            ],
        ]);
    }
}
