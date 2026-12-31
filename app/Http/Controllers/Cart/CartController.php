<?php

namespace App\Http\Controllers\Cart;

use App\Actions\Cart\AddToCart;
use App\Actions\Cart\ClearCart;
use App\Actions\Cart\RemoveCartItem;
use App\Actions\Cart\UpdateCartItem;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddToCartRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Cart\CartCalculator;
use App\Services\Cart\CartManager;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(
        private readonly CartManager $carts,
        private readonly CartCalculator $calculator,
        private readonly AddToCart $addToCart,
        private readonly UpdateCartItem $updateCartItem,
        private readonly RemoveCartItem $removeCartItem,
        private readonly ClearCart $clearCart,
    ) {}

    public function show(Request $request): Response
    {
        $cart = $this->carts->current($request, create: false);
        $payload = $cart === null ? $this->emptyPayload() : $this->calculator->handle($cart);

        return Inertia::render('cart/show', [
            'cart' => $payload,
            'items' => $payload['items'],
            'subtotal_cents' => $payload['subtotal_cents'],
            'meta' => [
                'title' => 'Your cart',
                'description' => 'Review the items in your cart before checkout.',
            ],
        ]);
    }

    public function storeItem(AddToCartRequest $request): RedirectResponse
    {
        /** @var array{product_id: int, quantity: int} $validated */
        $validated = $request->validated();
        $product = Product::withTrashed()->findOrFail((int) $validated['product_id']);

        abort_if($product->status === ProductStatus::PendingPurchase, 404);

        $quantity = (int) $validated['quantity'];
        $cart = $this->carts->current($request, create: false);

        if ($cart === null) {
            $this->addToCart->validateProduct($product, $quantity);
            $cart = $this->carts->current($request);
        }

        $this->addToCart->handle($cart, $product, $quantity);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Added to cart.']);

        return back();
    }

    public function updateItem(UpdateCartItemRequest $request, CartItem $cartItem): RedirectResponse
    {
        $cart = $this->carts->current($request, create: false);

        abort_if($cart === null, 404);

        /** @var array{quantity: int} $validated */
        $validated = $request->validated();
        $this->updateCartItem->handle($cart, $cartItem, (int) $validated['quantity']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cart updated.']);

        return back();
    }

    public function destroyItem(Request $request, CartItem $cartItem): RedirectResponse
    {
        $cart = $this->carts->current($request, create: false);

        abort_if($cart === null, 404);

        $this->removeCartItem->handle($cart, $cartItem);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Item removed from cart.']);

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $cart = $this->carts->current($request, create: false);

        if ($cart !== null) {
            $this->clearCart->handle($cart);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cart cleared.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyPayload(): array
    {
        $currency = $this->carts->currency();

        return [
            'items' => [],
            'subtotal_cents' => 0,
            'subtotal_formatted' => Money::format(0, $currency),
            'item_count' => 0,
            'count' => 0,
            'line_count' => 0,
            'currency' => $currency,
            'has_issues' => false,
            'has_blocking_issues' => false,
        ];
    }
}
