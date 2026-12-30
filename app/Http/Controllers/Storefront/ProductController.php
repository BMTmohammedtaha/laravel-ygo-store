<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSingleDetail;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $products = Product::query()
            ->visible()
            ->with([
                'category',
                'images',
                'singleDetail.cardPrinting.card',
                'singleDetail.cardPrinting.set',
                'singleDetail.cardPrinting.rarity',
                'singleDetail.cardPrinting.language',
                'singleDetail.condition',
            ])
            ->latest()
            ->paginate(24)
            ->withQueryString()
            ->through(fn (Product $product): array => $this->presentProduct($product));

        return Inertia::render('storefront/products/index', [
            'products' => $products,
        ]);
    }

    public function show(Product $product): Response
    {
        $product->load([
            'category',
            'images',
            'singleDetail.cardPrinting.card',
            'singleDetail.cardPrinting.set',
            'singleDetail.cardPrinting.rarity',
            'singleDetail.cardPrinting.language',
            'singleDetail.condition',
        ]);

        abort_unless($product->status === ProductStatus::Active, 404);

        $card = $product->card();

        abort_if($card !== null && ! $card->isVisiblePublicly(), 404);

        return Inertia::render('storefront/products/show', [
            'product' => $this->presentProduct($product),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentProduct(Product $product): array
    {
        $detail = $product->singleDetail;
        $printing = $detail instanceof ProductSingleDetail ? $detail->cardPrinting : null;
        $card = $printing?->card;
        $image = $product->images->first(fn (ProductImage $image): bool => $image->is_primary)
            ?? $product->images->first();

        return [
            'id' => $product->id,
            'ulid' => $product->ulid,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'type' => $product->type->value,
            'price_cents' => $product->price_cents,
            'stock_quantity' => $product->stock_quantity,
            'availability' => $product->availability()->value,
            'status' => $product->status->value,
            'image_path' => $image->path ?? $card?->image_path,
            'card' => $card === null ? null : [
                'id' => $card->id,
                'name' => $card->name,
                'slug' => $card->slug,
                'status' => $card->status,
                'image_path' => $card->image_path,
            ],
            'set' => $printing?->set === null ? null : [
                'name' => $printing->set->name,
                'code' => $printing->set->code,
            ],
            'rarity' => $printing?->rarity?->name,
            'condition' => $detail?->condition?->name,
        ];
    }
}
