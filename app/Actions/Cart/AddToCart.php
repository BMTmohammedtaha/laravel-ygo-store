<?php

namespace App\Actions\Cart;

use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddToCart
{
    public const MAX_DISTINCT_LINES = 100;

    public function validateProduct(?Product $product, int $quantity): void
    {
        $this->assertProductAvailable($product);

        if ($product === null) {
            return;
        }

        $stock = (int) $product->stock_quantity;

        if ($quantity > $stock) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$stock} available.",
            ]);
        }
    }

    public function handle(Cart $cart, Product $product, int $quantity): CartItem
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be at least 1.',
            ]);
        }

        return DB::transaction(function () use ($cart, $product, $quantity): CartItem {
            /** @var Cart|null $lockedCart */
            $lockedCart = Cart::query()->whereKey($cart->getKey())->lockForUpdate()->first();

            if ($lockedCart === null) {
                throw ValidationException::withMessages([
                    'product_id' => 'Your cart is no longer available.',
                ]);
            }

            /** @var Product|null $lockedProduct */
            $lockedProduct = Product::withTrashed()->whereKey($product->getKey())->lockForUpdate()->first();

            $this->assertProductAvailable($lockedProduct);

            /** @var Product $lockedProduct */
            /** @var CartItem|null $existing */
            $existing = CartItem::query()
                ->where('cart_id', $lockedCart->getKey())
                ->where('product_id', $lockedProduct->getKey())
                ->lockForUpdate()
                ->first();

            if ($existing === null && $lockedCart->items()->count() >= self::MAX_DISTINCT_LINES) {
                throw ValidationException::withMessages([
                    'product_id' => 'Your cart cannot contain more than '.self::MAX_DISTINCT_LINES.' different products.',
                ]);
            }

            $stock = (int) $lockedProduct->stock_quantity;
            $newQuantity = $quantity + ($existing === null ? 0 : (int) $existing->quantity);

            if ($newQuantity > $stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$stock} available.",
                ]);
            }

            if ($existing !== null) {
                $existing->update(['quantity' => $newQuantity]);
                $item = $existing;
            } else {
                $item = $lockedCart->items()->create([
                    'product_id' => $lockedProduct->getKey(),
                    'quantity' => $quantity,
                    'unit_price_cents' => $lockedProduct->price_cents,
                ]);
            }

            $lockedCart->touch();

            return $item;
        });
    }

    private function assertProductAvailable(?Product $product): void
    {
        if ($product === null || $product->trashed() || $product->status !== ProductStatus::Active) {
            throw ValidationException::withMessages([
                'product_id' => 'This product is not available for purchase.',
            ]);
        }

        if (! $product->isPurchasable() && $product->stock_quantity > 0) {
            throw ValidationException::withMessages([
                'product_id' => 'This product is not available for purchase.',
            ]);
        }

        if ($product->stock_quantity <= 0) {
            throw ValidationException::withMessages([
                'product_id' => 'This product is out of stock.',
            ]);
        }
    }
}
