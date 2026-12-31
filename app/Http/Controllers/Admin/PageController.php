<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageRequest;
use App\Models\Page;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $this->queryString($request, 'status');
        $search = $this->queryString($request, 'search');

        $query = Page::query()->orderBy('title');

        if ($status === 'published') {
            $query->where('is_published', true);
        } elseif ($status === 'draft') {
            $query->where('is_published', false);
        }

        if ($search !== null) {
            $like = '%'.$search.'%';
            $query->where(function (Builder $builder) use ($like): void {
                $builder->where('title', 'like', $like)
                    ->orWhere('slug', 'like', $like);
            });
        }

        $pages = $query->paginate(20)->withQueryString()->through(fn (Page $page): array => [
            'id' => $page->id,
            'slug' => $page->slug,
            'title' => $page->title,
            'excerpt' => $page->excerpt,
            'is_published' => $page->is_published,
            'is_reserved' => $page->isReserved(),
            'published_at' => $page->published_at?->toIso8601String(),
            'updated_at' => $page->updated_at?->toIso8601String(),
            'public_url' => $page->isReserved() ? '/'.$page->slug : '/pages/'.$page->slug,
        ]);

        return Inertia::render('admin/pages/index', [
            'pages' => $pages,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/pages/form', [
            'mode' => 'create',
            'page' => null,
        ]);
    }

    public function store(PageRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $data = $request->validated();
        $isPublished = (bool) $data['is_published'];

        $page = Page::query()->create([
            'slug' => $data['slug'],
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'],
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($data['published_at'] ?? now()) : ($data['published_at'] ?? null),
        ]);

        $activity->log('page.created', 'Page '.$page->slug.' created', $page, [
            'slug' => $page->slug,
            'is_published' => $page->is_published,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Page created.']);

        return to_route('admin.pages.edit', $page);
    }

    public function edit(Page $page): Response
    {
        return Inertia::render('admin/pages/form', [
            'mode' => 'edit',
            'page' => [
                'id' => $page->id,
                'slug' => $page->slug,
                'title' => $page->title,
                'excerpt' => $page->excerpt,
                'body' => $page->body,
                'meta_title' => $page->meta_title,
                'meta_description' => $page->meta_description,
                'is_published' => $page->is_published,
                'is_reserved' => $page->isReserved(),
                'published_at' => $page->published_at?->format('Y-m-d\TH:i'),
                'public_url' => $page->isReserved() ? '/'.$page->slug : '/pages/'.$page->slug,
            ],
        ]);
    }

    public function update(PageRequest $request, Page $page, ActivityLogger $activity): RedirectResponse
    {
        $data = $request->validated();
        $isPublished = (bool) $data['is_published'];

        $publishedAt = $data['published_at'] ?? $page->published_at;
        if ($isPublished && $publishedAt === null) {
            $publishedAt = now();
        }

        $page->update([
            'slug' => $data['slug'],
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'],
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
        ]);

        $activity->log('page.updated', 'Page '.$page->slug.' updated', $page, [
            'slug' => $page->slug,
            'is_published' => $page->is_published,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Page updated.']);

        return to_route('admin.pages.edit', $page);
    }

    public function destroy(Page $page, ActivityLogger $activity): RedirectResponse
    {
        if ($page->isReserved()) {
            throw ValidationException::withMessages([
                'page' => 'Reserved pages cannot be deleted. Unpublish the page instead.',
            ]);
        }

        $slug = $page->slug;
        $page->delete();

        $activity->log('page.deleted', 'Page '.$slug.' deleted', null, ['slug' => $slug]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Page deleted.']);

        return to_route('admin.pages.index');
    }

    private function queryString(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
