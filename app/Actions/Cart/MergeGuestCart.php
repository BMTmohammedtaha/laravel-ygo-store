<?php

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\CartManager;
use Illuminate\Support\Facades\DB;

class MergeGuestCart
{
    /**
     * @return array{merged: bool, adjusted: bool, cart: Cart|null}
     */
    public function handle(User $user, string $rawToken): array
    {
        $guest = Cart::query()
            ->where('token', CartManager::hashToken($rawToken))
            ->whereNull('user_id')
            ->first();

        if ($guest === null) {
            return ['merged' => false, 'adjusted' => false, 'cart' => null];
        }

        $adjusted = false;

        /** @var array{merged: bool, adjusted: bool, cart: Cart|null} $result */
        $result = DB::transaction(function () use ($user, $guest, &$adjusted): array {
            $userCart = Cart::forUser($user);

            $lockedCarts = Cart::query()
                ->whereIn('id', [$guest->getKey(), $userCart->getKey()])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var Cart|null $lockedGuest */
            $lockedGuest = $lockedCarts->get($guest->getKey());

            if ($lockedGuest === null || $lockedGuest->user_id !== null || $lockedGuest->getKey() === $userCart->getKey()) {
                return ['merged' => false, 'adjusted' => $adjusted, 'cart' => $userCart];
            }

            $this->cleanGuestItems($lockedGuest, $adjusted);
            $this->mergeIntoExistingCart($userCart, $lockedGuest, $adjusted);
            $lockedGuest->delete();
            $userCart->touch();

            return ['merged' => true, 'adjusted' => $adjusted, 'cart' => $userCart];
        });

        return $result;
    }

    private function mergeIntoExistingCart(Cart $userCart, Cart $guest, bool &$adjusted): void
    {
        $guestItems = $guest->items()->orderBy('product_id')->get();

        foreach ($guestItems as $guestItem) {
            /** @var Product|null $product */
            $product = Product::withTrashed()
                ->with(['singleDetail.cardPrinting.card'])
                ->whereKey($guestItem->product_id)
                ->lockForUpdate()
                ->first();

            if ($product === null || ! $product->isPurchasable()) {
                $guestItem->delete();
                $adjusted = true;

                continue;
            }

            /** @var CartItem|null $existing */
            $existing = CartItem::query()
                ->where('cart_id', $userCart->getKey())
                ->where('product_id', $guestItem->product_id)
                ->lockForUpdate()
                ->first();

            $stock = (int) $product->stock_quantity;
            $guestQuantity = min((int) $guestItem->quantity, $stock);

            if ($existing === null) {
                if ($guestQuantity < 1) {
                    $adjusted = true;

                    continue;
                }

                if ($guestQuantity < (int) $guestItem->quantity) {
                    $adjusted = true;
                }

                $userCart->items()->create([
                    'product_id' => $product->getKey(),
                    'quantity' => $guestQuantity,
                    'unit_price_cents' => $product->price_cents,
                ]);

                continue;
            }

            $sum = (int) $existing->quantity + $guestQuantity;
            $newQuantity = min($stock, $sum);

            if ($newQuantity < $sum || $guestQuantity < (int) $guestItem->quantity) {
                $adjusted = true;
            }

            if ($newQuantity < 1) {
                $adjusted = true;

                continue;
            }

            if ($newQuantity !== (int) $existing->quantity) {
                $existing->update(['quantity' => $newQuantity]);
            }
        }
    }

    private function cleanGuestItems(Cart $guest, bool &$adjusted): void
    {
        $items = $guest->items()->with('product.singleDetail.cardPrinting.card')->orderBy('product_id')->get();

        foreach ($items as $item) {
            /** @var Product|null $product */
            $product = $item->product;

            if ($product === null || ! $product->isPurchasable()) {
                $item->delete();
                $adjusted = true;

                continue;
            }

            $stock = (int) $product->stock_quantity;
            $quantity = (int) $item->quantity;

            if ($quantity > $stock) {
                $item->update(['quantity' => $stock]);
                $adjusted = true;
            }
        }
    }
}
