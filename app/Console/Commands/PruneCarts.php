<?php

namespace App\Console\Commands;

use App\Models\Cart;
use Illuminate\Console\Command;

class PruneCarts extends Command
{
    protected $signature = 'carts:prune {--days=30 : Prune guest carts idle for more than this many days} {--empty-days=7 : Prune empty carts idle for more than this many days}';

    protected $description = 'Prune stale guest carts and empty carts';

    public function handle(): int
    {
        $guestDays = max(1, (int) $this->option('days'));
        $emptyDays = max(1, (int) $this->option('empty-days'));

        $guestCarts = 0;
        $emptyCarts = 0;

        $guestIds = Cart::query()
            ->whereNull('user_id')
            ->where('updated_at', '<', now()->subDays($guestDays))
            ->select('id');

        Cart::query()
            ->whereIn('id', $guestIds)
            ->select('id')
            ->chunkById(100, function ($carts) use (&$guestCarts): void {
                $ids = $carts->pluck('id')->all();
                $guestCarts += Cart::query()->whereIn('id', $ids)->delete();
            });

        $emptyCartsQuery = Cart::query()
            ->whereDoesntHave('items')
            ->where('updated_at', '<', now()->subDays($emptyDays));

        $emptyCartsQuery->select('id')->chunkById(100, function ($carts) use (&$emptyCarts): void {
            $ids = $carts->pluck('id')->all();
            $emptyCarts += Cart::query()->whereIn('id', $ids)->delete();
        });

        $this->info("Pruned {$guestCarts} guest cart(s) and {$emptyCarts} empty cart(s).");

        return self::SUCCESS;
    }
}
