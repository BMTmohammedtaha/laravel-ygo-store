<?php

namespace App\Observers;

use App\Models\ProductCategory;
use App\Services\Content\StorefrontCache;

class ProductCategoryObserver
{
    public function saved(ProductCategory $category): void
    {
        $this->flush();
    }

    public function deleted(ProductCategory $category): void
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
