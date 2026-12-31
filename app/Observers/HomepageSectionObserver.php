<?php

namespace App\Observers;

use App\Models\HomepageSection;
use App\Services\Content\StorefrontCache;

class HomepageSectionObserver
{
    public function saved(HomepageSection $section): void
    {
        app(StorefrontCache::class)->flushHomepage();
    }

    public function deleted(HomepageSection $section): void
    {
        app(StorefrontCache::class)->flushHomepage();
    }
}
