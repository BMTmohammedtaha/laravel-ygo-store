<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class StaticPageController extends Controller
{
    public function show(string $slug): Response
    {
        $page = Page::query()->where('slug', $slug)->where('is_published', true)->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))->firstOrFail();

        return Inertia::render('storefront/page', [
            'page' => ['title' => $page->title, 'slug' => $page->slug, 'excerpt' => $page->excerpt, 'html' => Str::markdown($page->body, ['html_input' => 'strip', 'allow_unsafe_links' => false])],
            'meta' => ['title' => $page->meta_title ?: $page->title, 'description' => $page->meta_description ?: $page->excerpt ?: $page->title],
        ]);
    }
}
