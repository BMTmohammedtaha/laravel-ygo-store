<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BannerPlacement;
use App\Exceptions\InvalidImageException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;
use App\Services\ActivityLogger;
use App\Services\Images\ImageProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BannerController extends Controller
{
    public function index(Request $request): Response
    {
        $placement = $this->queryString($request, 'placement');
        $active = $this->queryString($request, 'status');

        $query = Banner::query()->orderBy('sort_order')->orderBy('id');

        if ($placement !== null && BannerPlacement::tryFrom($placement) !== null) {
            $query->where('placement', $placement);
        }

        if ($active === 'active') {
            $query->where('is_active', true);
        } elseif ($active === 'inactive') {
            $query->where('is_active', false);
        }

        $banners = $query->get()->map(fn (Banner $banner): array => $this->serializeBanner($banner))->all();

        return Inertia::render('admin/banners/index', [
            'banners' => $banners,
            'filters' => [
                'placement' => $placement,
                'status' => $active,
            ],
            'placements' => BannerPlacement::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/banners/form', [
            'mode' => 'create',
            'banner' => null,
            'placements' => BannerPlacement::options(),
        ]);
    }

    public function store(BannerRequest $request, ImageProcessor $images, ActivityLogger $activity): RedirectResponse
    {
        $data = $request->validated();
        /** @var UploadedFile $file */
        $file = $request->file('image');

        try {
            $processed = $images->storeUploadedImage($file, 'banners', [
                'max_width' => 2000,
                'max_height' => 1200,
                'thumbnail_width' => 480,
            ]);
        } catch (InvalidImageException $exception) {
            throw ValidationException::withMessages(['image' => $exception->getMessage()]);
        }

        $banner = Banner::query()->create([
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'image_path' => $processed->path,
            'link_url' => $data['link_url'] ?? null,
            'link_label' => $data['link_label'] ?? null,
            'placement' => $data['placement'],
            'sort_order' => (int) $data['sort_order'],
            'is_active' => (bool) $data['is_active'],
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ]);

        $activity->log('banner.created', 'Banner created', $banner, [
            'placement' => $banner->placement->value,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Banner created.']);

        return to_route('admin.banners.index');
    }

    public function edit(Banner $banner): Response
    {
        return Inertia::render('admin/banners/form', [
            'mode' => 'edit',
            'banner' => $this->serializeBanner($banner),
            'placements' => BannerPlacement::options(),
        ]);
    }

    public function update(BannerRequest $request, Banner $banner, ImageProcessor $images, ActivityLogger $activity): RedirectResponse
    {
        $data = $request->validated();
        $oldPath = $banner->image_path;
        $newPath = $oldPath;

        if ($request->hasFile('image')) {
            /** @var UploadedFile $file */
            $file = $request->file('image');

            try {
                $processed = $images->storeUploadedImage($file, 'banners', [
                    'max_width' => 2000,
                    'max_height' => 1200,
                    'thumbnail_width' => 480,
                ]);
            } catch (InvalidImageException $exception) {
                throw ValidationException::withMessages(['image' => $exception->getMessage()]);
            }

            $newPath = $processed->path;
        }

        $banner->update([
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'image_path' => $newPath,
            'link_url' => $data['link_url'] ?? null,
            'link_label' => $data['link_label'] ?? null,
            'placement' => $data['placement'],
            'sort_order' => (int) $data['sort_order'],
            'is_active' => (bool) $data['is_active'],
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ]);

        if ($newPath !== $oldPath) {
            $this->deleteBannerFiles($images, $oldPath);
        }

        $activity->log('banner.updated', 'Banner updated', $banner, [
            'placement' => $banner->placement->value,
            'is_active' => $banner->is_active,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Banner updated.']);

        return to_route('admin.banners.index');
    }

    public function destroy(Banner $banner, ImageProcessor $images, ActivityLogger $activity): RedirectResponse
    {
        $path = $banner->image_path;
        $bannerId = $banner->id;
        $banner->delete();

        $this->deleteBannerFiles($images, $path);

        $activity->log('banner.deleted', 'Banner deleted', null, ['banner_id' => $bannerId]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Banner deleted.']);

        return to_route('admin.banners.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeBanner(Banner $banner): array
    {
        return [
            'id' => $banner->id,
            'title' => $banner->title,
            'subtitle' => $banner->subtitle,
            'image_path' => $banner->image_path,
            'link_url' => $banner->link_url,
            'link_label' => $banner->link_label,
            'placement' => $banner->placement->value,
            'sort_order' => $banner->sort_order,
            'is_active' => $banner->is_active,
            'starts_at' => $banner->starts_at?->format('Y-m-d\TH:i'),
            'ends_at' => $banner->ends_at?->format('Y-m-d\TH:i'),
        ];
    }

    private function deleteBannerFiles(ImageProcessor $images, string $path): void
    {
        $images->delete($path);

        if (str_ends_with($path, '.webp')) {
            $images->delete(Str::replaceLast('.webp', '-thumb.webp', $path));
        }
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
