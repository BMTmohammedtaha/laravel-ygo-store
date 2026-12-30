<?php

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\PlaceOrder;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function __construct(private readonly PlaceOrder $placeOrder) {}

    public function show(Request $request): Response
    {
        $cart = Cart::forUser($request->user());
        $cart->load(['items.product.singleDetail.cardPrinting.card']);

        $items = $cart->items->map(fn ($item): array => [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'name' => $item->product->name,
            'quantity' => $item->quantity,
            'price_cents' => $item->product->price_cents,
            'line_total_cents' => $item->product->price_cents * $item->quantity,
        ]);

        return Inertia::render('checkout/show', [
            'items' => $items,
            'subtotal_cents' => $items->sum('line_total_cents'),
            'payment_methods' => ['manual', 'cash_on_delivery'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['nullable', 'string', Rule::in(['manual', 'cash_on_delivery'])],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'shipping' => ['nullable', 'array'],
            'shipping.first_name' => ['nullable', 'string', 'max:255'],
            'shipping.last_name' => ['nullable', 'string', 'max:255'],
            'shipping.company' => ['nullable', 'string', 'max:255'],
            'shipping.phone' => ['nullable', 'string', 'max:30'],
            'shipping.line_1' => ['nullable', 'string', 'max:255'],
            'shipping.line_2' => ['nullable', 'string', 'max:255'],
            'shipping.city' => ['nullable', 'string', 'max:255'],
            'shipping.state' => ['nullable', 'string', 'max:100'],
            'shipping.postal_code' => ['nullable', 'string', 'max:20'],
            'shipping.country' => ['nullable', 'string', 'size:2'],
            'billing' => ['nullable', 'array'],
            'billing_same_as_shipping' => ['nullable', 'boolean'],
        ]);

        $cart = Cart::forUser($request->user());
        $order = $this->placeOrder->handle($request->user(), $cart, $data);

        return redirect()->route('orders.confirmation', $order);
    }
}
