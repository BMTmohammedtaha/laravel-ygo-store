<?php

namespace App\Http\Controllers\Cart;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $cart = Cart::forUser($user);
        $cart->load(['items.product.singleDetail.cardPrinting.card']);

        $items = $cart->items->map(fn (CartItem $item): array => [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'name' => $item->product->name,
            'slug' => $item->product->slug,
            'quantity' => $item->quantity,
            'price_cents' => $item->product->price_cents,
            'line_total_cents' => $item->product->price_cents * $item->quantity,
            'stock_quantity' => $item->product->stock_quantity,
        ]);

        return Inertia::render('cart/show', [
            'items' => $items,
            'subtotal_cents' => $items->sum('line_total_cents'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $product = Product::query()->visible()->whereKey($validated['product_id'])->firstOrFail();
        $quantity = (int) ($validated['quantity'] ?? 1);

        if ($quantity > $product->stock_quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Requested quantity exceeds available stock.',
            ]);
        }

        $cart = Cart::forUser($user);
        $item = $cart->items()->where('product_id', $product->id)->first();
        $newQuantity = $quantity + ($item->quantity ?? 0);

        if ($newQuantity > $product->stock_quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Requested quantity exceeds available stock.',
            ]);
        }

        $cart->items()->updateOrCreate(
            ['product_id' => $product->id],
            ['quantity' => $newQuantity, 'unit_price_cents' => $product->price_cents],
        );

        return back()->with('success', 'Added to cart.');
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->authorizeItem($request, $cartItem);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $product = $cartItem->product;

        if ((int) $validated['quantity'] > $product->stock_quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Requested quantity exceeds available stock.',
            ]);
        }

        $cartItem->update(['quantity' => (int) $validated['quantity']]);

        return back()->with('success', 'Cart updated.');
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->authorizeItem($request, $cartItem);
        $cartItem->delete();

        return back()->with('success', 'Item removed from cart.');
    }

    public function clear(Request $request): RedirectResponse
    {
        Cart::forUser($request->user())->items()->delete();

        return back()->with('success', 'Cart cleared.');
    }

    private function authorizeItem(Request $request, CartItem $cartItem): void
    {
        $cart = $cartItem->cart;
        abort_unless($cart !== null && $cart->user_id === $request->user()->id, 403);
    }
}
