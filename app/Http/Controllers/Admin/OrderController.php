<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Orders\ApproveOrder;
use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\TransitionOrderStatus;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransitionException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly ApproveOrder $approveOrder,
        private readonly CancelOrder $cancelOrder,
        private readonly TransitionOrderStatus $transitionOrderStatus,
    ) {}

    public function index(Request $request): Response
    {
        $orders = Order::query()
            ->with('user')
            ->withCount('items')
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Order $order): array => [
                'id' => $order->id,
                'ulid' => $order->ulid,
                'order_number' => $order->order_number,
                'customer_email' => $order->email,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'grand_total_cents' => $order->grand_total_cents,
                'currency' => $order->currency,
                'items_count' => $order->items_count,
                'placed_at' => $order->placed_at?->toIso8601String(),
                'created_at' => $order->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/orders/index', [
            'orders' => $orders,
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load(['user', 'items.product', 'items.card', 'addresses', 'payments']);

        return Inertia::render('admin/orders/show', [
            'order' => [
                'id' => $order->id,
                'ulid' => $order->ulid,
                'order_number' => $order->order_number,
                'customer_email' => $order->email,
                'customer_phone' => $order->phone,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'subtotal_cents' => $order->subtotal_cents,
                'grand_total_cents' => $order->grand_total_cents,
                'currency' => $order->currency,
                'customer_note' => $order->customer_note,
                'placed_at' => $order->placed_at?->toIso8601String(),
                'confirmed_at' => $order->confirmed_at?->toIso8601String(),
                'cancelled_at' => $order->cancelled_at?->toIso8601String(),
                'items' => $order->items->map(fn ($item): array => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'card_id' => $item->card_id,
                    'name' => $item->product_name,
                    'sku' => $item->sku,
                    'quantity' => $item->quantity,
                    'unit_price_cents' => $item->unit_price_cents,
                    'line_total_cents' => $item->line_total_cents,
                    'product_status' => $item->product?->status->value,
                    'card_status' => $item->card?->status,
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
                'payments' => $order->payments->map(fn ($payment): array => [
                    'id' => $payment->id,
                    'method' => $payment->method->value,
                    'status' => $payment->status->value,
                    'amount_cents' => $payment->amount_cents,
                ])->all(),
            ],
        ]);
    }

    public function approve(Request $request, Order $order): RedirectResponse
    {
        try {
            $this->approveOrder->handle($order, $request->user());
        } catch (InvalidOrderTransitionException $exception) {
            throw ValidationException::withMessages(['order' => $exception->getMessage()]);
        }

        return back()->with('success', 'Order approved.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        try {
            $this->cancelOrder->handle($order, $request->user());
        } catch (InvalidOrderTransitionException $exception) {
            throw ValidationException::withMessages(['order' => $exception->getMessage()]);
        }

        return back()->with('success', 'Order cancelled.');
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(OrderStatus::values())],
        ]);

        try {
            $this->transitionOrderStatus->handle(
                $order,
                OrderStatus::from($validated['status']),
                $request->user(),
            );
        } catch (InvalidOrderTransitionException $exception) {
            throw ValidationException::withMessages(['status' => $exception->getMessage()]);
        }

        return back()->with('success', 'Order status updated.');
    }
}
