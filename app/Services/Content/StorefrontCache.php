<?php

namespace App\Services\Content;

use Closure;
use Illuminate\Support\Facades\Cache;

class StorefrontCache
{
    /**
     * @param  Closure(): array{banners: list<array<string, mixed>>, sections: list<array<string, mixed>>}  $resolver
     * @return array{banners: list<array<string, mixed>>, sections: list<array<string, mixed>>}
     */
    public function homepage(Closure $resolver): array
    {
        return Cache::remember('storefront.homepage', 300, $resolver);
    }

    /**
     * @param  Closure(): array{title: string, slug: string, excerpt: string|null, body: string, meta_title: string|null, meta_description: string|null}  $resolver
     * @return array{title: string, slug: string, excerpt: string|null, body: string, meta_title: string|null, meta_description: string|null}
     */
    public function page(string $slug, Closure $resolver): array
    {
        return Cache::remember('storefront.page.'.sha1($slug), 3600, $resolver);
    }

    public function flushPage(string $slug): void
    {
        Cache::forget('storefront.page.'.sha1($slug));
    }

    public function flushNavigation(): void
    {
        Cache::forget('storefront.navigation');
    }

    public function flushHomepage(): void
    {
        Cache::forget('storefront.homepage');
    }

    public function flushAll(): void
    {
        $this->flushNavigation();
        $this->flushHomepage();
    }
}
