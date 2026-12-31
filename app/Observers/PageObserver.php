<?php

namespace App\Observers;

use App\Models\Page;
use App\Services\Content\StorefrontCache;

class PageObserver
{
    public function updating(Page $page): void
    {
        if ($page->isDirty('slug')) {
            app(StorefrontCache::class)->flushPage((string) $page->getOriginal('slug'));
        }
    }

    public function saved(Page $page): void
    {
        $cache = app(StorefrontCache::class);
        $cache->flushPage((string) $page->getOriginal('slug'));
        $cache->flushPage($page->slug);
        $cache->flushNavigation();
    }

    public function deleted(Page $page): void
    {
        $cache = app(StorefrontCache::class);
        $cache->flushPage($page->slug);
        $cache->flushNavigation();
    }
}
