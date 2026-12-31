<?php

namespace App\Observers;

use App\Models\Banner;
use App\Services\Content\StorefrontCache;

class BannerObserver
{
    public function saved(Banner $banner): void
    {
        app(StorefrontCache::class)->flushHomepage();
    }

    public function deleted(Banner $banner): void
    {
        app(StorefrontCache::class)->flushHomepage();
    }
}
