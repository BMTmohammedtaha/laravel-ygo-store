<?php

namespace App\Actions\Cart;

use App\Models\Cart;
use Illuminate\Support\Facades\DB;

class ClearCart
{
    public function handle(Cart $cart): int
    {
        return DB::transaction(function () use ($cart): int {
            $deleted = $cart->items()->delete();
            $cart->touch();

            return $deleted;
        });
    }
}
