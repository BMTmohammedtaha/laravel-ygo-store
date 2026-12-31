<?php

namespace App\Observers;

use App\Models\Product;
use App\Services\Content\StorefrontCache;

class ProductObserver
{
    public function saved(Product $product): void
    {
        $this->flush();
    }

    public function deleted(Product $product): void
    {
        $this->flush();
    }

    public function restored(Product $product): void
    {
        $this->flush();
    }

    private function flush(): void
    {
        $cache = app(StorefrontCache::class);
        $cache->flushHomepage();
        $cache->flushNavigation();
    }
}
