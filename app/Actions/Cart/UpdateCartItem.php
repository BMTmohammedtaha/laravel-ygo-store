<?php

namespace App\Actions\Cart;

use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateCartItem
{
    public function handle(Cart $cart, CartItem $item, int $quantity): CartItem
    {
        abort_unless($item->cart_id === $cart->id, 404);

        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be at least 1.',
            ]);
        }

        return DB::transaction(function () use ($cart, $item, $quantity): CartItem {
            /** @var CartItem $lockedItem */
            $lockedItem = CartItem::query()->whereKey($item->getKey())->lockForUpdate()->firstOrFail();

            abort_unless($lockedItem->cart_id === $cart->id, 404);

            /** @var Product|null $product */
            $product = Product::withTrashed()->whereKey($lockedItem->product_id)->lockForUpdate()->first();

            if (
                $product === null
                || $product->trashed()
                || $product->status !== ProductStatus::Active
                || ! $product->isPurchasable()
            ) {
                throw ValidationException::withMessages([
                    'quantity' => 'This product is no longer available. Remove it from your cart.',
                ]);
            }

            $stock = (int) $product->stock_quantity;

            if ($quantity > $stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$stock} available.",
                ]);
            }

            $lockedItem->update(['quantity' => $quantity]);
            $cart->touch();

            return $lockedItem;
        });
    }
}
