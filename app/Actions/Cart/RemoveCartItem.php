<?php

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Support\Facades\DB;

class RemoveCartItem
{
    public function handle(Cart $cart, CartItem $item): void
    {
        abort_unless($item->cart_id === $cart->id, 404);

        DB::transaction(function () use ($cart, $item): void {
            CartItem::query()
                ->whereKey($item->getKey())
                ->where('cart_id', $cart->getKey())
                ->delete();

            $cart->touch();
        });
    }
}
