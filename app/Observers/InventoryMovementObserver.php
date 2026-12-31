<?php

namespace App\Observers;

use App\Models\InventoryMovement;
use App\Services\Content\StorefrontCache;

class InventoryMovementObserver
{
    public function created(InventoryMovement $movement): void
    {
        $cache = app(StorefrontCache::class);
        $cache->flushHomepage();
        $cache->flushNavigation();
    }
}
