<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ActivityLogger;
use App\Services\Products\ProductImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductImageController extends Controller
{
    public function store(Request $request, Product $product, ProductImageService $images): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || ((int) $product->owner_id === (int) $request->user()->id && $request->user()->hasPermission('products.manage')), 404);
        $data = $request->validate(['images' => ['required', 'array', 'min:1', 'max:10'], 'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $images->storeMany($product, array_values($data['images']));
        app(ActivityLogger::class)->log('product.images_updated', 'Product images uploaded', $product, ['count' => count($data['images'])]);

        return back()->with('success', 'Images uploaded.');
    }

    public function update(Request $request, Product $product, ProductImage $image, ProductImageService $images): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || ((int) $product->owner_id === (int) $request->user()->id && $request->user()->hasPermission('products.manage')), 404);
        abort_unless($image->product_id === $product->id, 404);
        $data = $request->validate(['alt' => ['nullable', 'string', 'max:255'], 'sort_order' => ['sometimes', 'integer', 'between:0,65535'], 'is_primary' => ['sometimes', 'boolean']]);
        $images->update($image, $data);

        return back()->with('success', 'Image updated.');
    }

    public function destroy(Request $request, Product $product, ProductImage $image, ProductImageService $images): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || ((int) $product->owner_id === (int) $request->user()->id && $request->user()->hasPermission('products.manage')), 404);
        abort_unless($image->product_id === $product->id, 404);
        $images->delete($image);
        app(ActivityLogger::class)->log('product.images_updated', 'Product image deleted', $product, ['image_id' => $image->id]);

        return back()->with('success', 'Image deleted.');
    }
}
