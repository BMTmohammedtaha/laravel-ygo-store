<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderConfirmationController extends Controller
{
    public function show(Request $request, Order $order): Response
    {
        $user = $request->user();
        abort_unless($user->id === $order->user_id || $user->isAdmin(), 403);

        $order->load(['items.product', 'items.card', 'addresses', 'payments']);

        return Inertia::render('orders/confirmation', [
            'order' => [
                'id' => $order->id,
                'ulid' => $order->ulid,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'subtotal_cents' => $order->subtotal_cents,
                'grand_total_cents' => $order->grand_total_cents,
                'currency' => $order->currency,
                'placed_at' => $order->placed_at?->toIso8601String(),
                'items' => $order->items->map(fn ($item): array => [
                    'id' => $item->id,
                    'name' => $item->product_name,
                    'sku' => $item->sku,
                    'quantity' => $item->quantity,
                    'unit_price_cents' => $item->unit_price_cents,
                    'line_total_cents' => $item->line_total_cents,
                ])->all(),
                'addresses' => $order->addresses->map(fn ($address): array => [
                    'type' => $address->type,
                    'first_name' => $address->first_name,
                    'last_name' => $address->last_name,
                    'line_1' => $address->line_1,
                    'city' => $address->city,
                    'postal_code' => $address->postal_code,
                    'country' => $address->country,
                ])->all(),
            ],
        ]);
    }
}
