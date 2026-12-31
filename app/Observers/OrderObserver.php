<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\Content\StorefrontCache;

class OrderObserver
{
    public function saved(Order $order): void
    {
        app(StorefrontCache::class)->flushHomepage();
    }

    public function deleted(Order $order): void
    {
        app(StorefrontCache::class)->flushHomepage();
    }
}
