<?php

namespace App\Services\Products;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Images\ImageProcessor;
use App\Services\Images\RemoteImageImporter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductImageService
{
    public function __construct(private readonly ImageProcessor $processor) {}

    /** @param list<UploadedFile> $files */
    public function storeMany(Product $product, array $files): int
    {
        if ($product->images()->count() + count($files) > 10) {
            throw ValidationException::withMessages(['images' => 'A product may have at most 10 images.']);
        }

        $made = 0;
        foreach ($files as $file) {
            $processed = $this->processor->storeUploadedImage($file, 'products/'.$product->ulid, ['max_bytes' => 5_000_000]);
            $image = $product->images()->create([
                'path' => $processed->path,
                'thumb_path' => $processed->thumbPath,
                'width' => $processed->width,
                'height' => $processed->height,
                'alt' => $product->name,
                'sort_order' => $product->images()->count(),
                'is_primary' => ! $product->images()->exists(),
            ]);
            $made++;
        }

        return $made;
    }

    public function storeFromUrl(Product $product, string $url): ProductImage
    {
        if ($product->images()->count() >= 10) {
            throw ValidationException::withMessages(['product_image_url' => 'A product may have at most 10 images.']);
        }
        $processed = app(RemoteImageImporter::class)->store($url, 'products/'.$product->ulid, 'product_image_url');

        return $product->images()->create([
            'path' => $processed->path,
            'thumb_path' => $processed->thumbPath,
            'width' => $processed->width,
            'height' => $processed->height,
            'alt' => $product->name,
            'sort_order' => $product->images()->count(),
            'is_primary' => ! $product->images()->exists(),
        ]);
    }

    /** @param array<string, mixed> $data */
    public function update(ProductImage $image, array $data): ProductImage
    {
        return DB::transaction(function () use ($image, $data): ProductImage {
            if (($data['is_primary'] ?? false) === true) {
                ProductImage::query()->where('product_id', $image->product_id)->update(['is_primary' => false]);
            }
            $image->fill($data)->save();

            return $image->refresh();
        });
    }

    public function delete(ProductImage $image): void
    {
        $product = $image->product;
        $wasPrimary = $image->is_primary;
        Storage::disk('public')->delete(array_filter([$image->path, $image->thumb_path]));
        $image->delete();

        if ($wasPrimary && $product !== null) {
            $product->images()->orderBy('sort_order')->orderBy('id')->first()?->update(['is_primary' => true]);
        }
    }
}
