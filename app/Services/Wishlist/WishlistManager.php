<?php

namespace App\Services\Wishlist;

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;

class WishlistManager
{
    public function find(User $user): ?Wishlist
    {
        return Wishlist::query()->where('user_id', $user->getKey())->first();
    }

    public function forUser(User $user): Wishlist
    {
        return Wishlist::query()->firstOrCreate(['user_id' => $user->getKey()]);
    }

    public function getOrCreate(User $user): Wishlist
    {
        return $this->forUser($user);
    }

    public function toggle(User $user, Product $product): bool
    {
        if ($this->has($user, $product)) {
            $this->remove($user, $product);

            return false;
        }

        $this->add($user, $product);

        return true;
    }

    public function add(User $user, Product $product): WishlistItem
    {
        $wishlist = $this->forUser($user);

        /** @var WishlistItem $item */
        $item = $wishlist->items()->firstOrCreate(['product_id' => $product->getKey()]);

        return $item;
    }

    public function remove(User $user, Product $product): void
    {
        WishlistItem::query()
            ->whereHas('wishlist', fn ($query) => $query->where('user_id', $user->getKey()))
            ->where('product_id', $product->getKey())
            ->delete();
    }

    public function has(User $user, Product $product): bool
    {
        return WishlistItem::query()
            ->whereHas('wishlist', fn ($query) => $query->where('user_id', $user->getKey()))
            ->where('product_id', $product->getKey())
            ->exists();
    }

    public function count(User $user): int
    {
        return WishlistItem::query()
            ->whereHas('wishlist', fn ($query) => $query->where('user_id', $user->getKey()))
            ->count();
    }
}
