<?php

namespace App\Services\Cart;

use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CartCalculator
{
    /**
     * @return array{
     *     items: list<array<string, mixed>>,
     *     subtotal_cents: int,
     *     subtotal_formatted: string,
     *     item_count: int,
     *     count: int,
     *     line_count: int,
     *     currency: string,
     *     has_issues: bool,
     *     has_blocking_issues: bool
     * }
     */
    public function calculate(Cart $cart): array
    {
        return $this->handle($cart);
    }

    /**
     * @return array{
     *     items: list<array<string, mixed>>,
     *     subtotal_cents: int,
     *     subtotal_formatted: string,
     *     item_count: int,
     *     count: int,
     *     line_count: int,
     *     currency: string,
     *     has_issues: bool,
     *     has_blocking_issues: bool
     * }
     */
    public function handle(Cart $cart): array
    {
        /** @var HasMany<CartItem, Cart> $itemsRelation */
        $itemsRelation = $cart->items();
        $itemsRelation->with(['product' => function ($query): void {
            /** @var Builder<Product> $query */
            $query->withTrashed()->with([
                'images',
                'singleDetail.cardPrinting.card',
                'singleDetail.cardPrinting.rarity',
                'singleDetail.cardPrinting.set',
                'singleDetail.cardPrinting.language',
                'singleDetail.condition',
            ]);
        }]);

        $items = $itemsRelation->orderBy('id')->get();
        $subtotal = 0;
        $itemCount = 0;
        $hasBlockingIssues = false;
        $hasPriceChanges = false;
        $rows = [];

        foreach ($items as $item) {
            $product = $item->product;
            $quantity = (int) $item->quantity;
            $itemCount += $quantity;

            $availability = 'ok';
            $availabilityMessage = null;

            if ($product === null || $product->trashed() || $product->status !== ProductStatus::Active) {
                $availability = 'unavailable';
                $availabilityMessage = 'This product is no longer available.';
            } elseif ($product->stock_quantity <= 0) {
                $availability = 'unavailable';
                $availabilityMessage = 'This product is out of stock.';
            } elseif (! $product->isPurchasable()) {
                $availability = 'unavailable';
                $availabilityMessage = 'This product is no longer available.';
            } elseif ($quantity > $product->stock_quantity) {
                $availability = 'insufficient_stock';
                $availabilityMessage = "Only {$product->stock_quantity} available.";
            }

            if ($availability !== 'ok') {
                $hasBlockingIssues = true;
            }

            $currentPrice = $product === null ? 0 : $product->price_cents;
            $snapshotPrice = $item->unit_price_cents === null ? null : (int) $item->unit_price_cents;
            $priceChanged = $snapshotPrice !== null && $snapshotPrice !== $currentPrice;

            if ($priceChanged) {
                $hasPriceChanges = true;
            }

            $lineTotal = $currentPrice * $quantity;
            $subtotal += $lineTotal;

            $rows[] = [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'ulid' => $product?->ulid,
                'name' => $product === null ? 'Unavailable product' : $product->name,
                'url' => $product === null ? null : '/products/'.$product->ulid,
                'image' => $this->imagePath($product),
                'image_path' => $this->imagePath($product),
                'image_alt' => $product?->name,
                'type' => $product?->type->value,
                'badges' => $this->badges($product),
                'quantity' => $quantity,
                'max_quantity' => $product === null ? 0 : max(0, (int) $product->stock_quantity),
                'stock_quantity' => $product === null ? 0 : max(0, (int) $product->stock_quantity),
                'unit_price_cents' => $currentPrice,
                'unit_price_formatted' => Money::format($currentPrice, $cart->currency),
                'line_total_cents' => $lineTotal,
                'line_total_formatted' => Money::format($lineTotal, $cart->currency),
                'price_changed' => $priceChanged,
                'previous_price_cents' => $snapshotPrice,
                'previous_price_formatted' => $snapshotPrice === null ? null : Money::format($snapshotPrice, $cart->currency),
                'availability' => $availability,
                'availability_message' => $availabilityMessage,
            ];
        }

        return [
            'items' => $rows,
            'subtotal_cents' => $subtotal,
            'subtotal_formatted' => Money::format($subtotal, $cart->currency),
            'item_count' => $itemCount,
            'count' => $itemCount,
            'line_count' => count($rows),
            'currency' => $cart->currency,
            'has_issues' => $hasBlockingIssues || $hasPriceChanges,
            'has_blocking_issues' => $hasBlockingIssues,
        ];
    }

    private function imagePath(?Product $product): ?string
    {
        if ($product === null) {
            return null;
        }

        $image = $product->images->first(fn ($item): bool => (bool) $item->is_primary) ?? $product->images->first();

        if ($image !== null) {
            return $image->path;
        }

        return $product->singleDetail?->cardPrinting?->card?->image_path;
    }

    /**
     * @return list<string>
     */
    private function badges(?Product $product): array
    {
        if ($product === null) {
            return [];
        }

        $detail = $product->singleDetail;
        $printing = $detail?->cardPrinting;

        return array_values(array_filter([
            $product->type->value,
            $detail?->condition?->name,
            $printing?->rarity?->name,
            $printing?->language?->name,
        ], fn (?string $value): bool => filled($value)));
    }
}
