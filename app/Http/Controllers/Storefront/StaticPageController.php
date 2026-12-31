<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\Content\StorefrontCache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class StaticPageController extends Controller
{
    public function show(string $slug, StorefrontCache $cache): Response
    {
        $page = $cache->page($slug, fn () => Page::query()->published()->where('slug', $slug)->firstOrFail()->only(['title', 'slug', 'excerpt', 'body', 'meta_title', 'meta_description']));

        return Inertia::render('storefront/page', [
            'page' => ['title' => $page['title'], 'slug' => $page['slug'], 'excerpt' => $page['excerpt'], 'html' => Str::markdown($page['body'], ['html_input' => 'strip', 'allow_unsafe_links' => false])],
            'meta' => ['title' => $page['meta_title'] ?: $page['title'], 'description' => $page['meta_description'] ?: $page['excerpt'] ?: $page['title']],
        ]);
    }
}
