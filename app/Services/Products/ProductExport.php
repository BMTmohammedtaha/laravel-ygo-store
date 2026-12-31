<?php

namespace App\Services\Products;

use App\Models\Product;
use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductExport
{
    /** @var list<string> */
    public const HEADERS = [
        'sku', 'type', 'name', 'slug', 'status', 'category_id', 'price', 'original_price', 'stock',
        'low_stock_threshold', 'is_featured', 'short_description', 'description', 'weight_grams',
        'meta_title', 'meta_description', 'detail_card_printing_id', 'detail_condition_id',
        'detail_format', 'detail_card_set_id', 'detail_includes_full_set', 'detail_notes',
        'detail_sealed_type', 'detail_language_id', 'detail_edition', 'detail_release_date',
        'detail_manufacturer', 'detail_card_count', 'detail_composition_description',
        'detail_accessory_type', 'detail_brand', 'detail_model', 'detail_color', 'detail_dimensions',
        'deck_cards', 'lot_items',
    ];

    public function response(User $user): StreamedResponse
    {
        return response()->streamDownload(function () use ($user): void {
            $stream = fopen('php://output', 'w');
            if (! is_resource($stream)) {
                return;
            }
            fputcsv($stream, self::HEADERS);
            Product::query()->manageableBy($user)->with(['singleDetail', 'deck.deckCards', 'setDetail', 'sealedDetail', 'lotDetail', 'accessoryDetail'])->orderBy('id')->chunk(300, function ($products) use ($stream): void {
                foreach ($products as $product) {
                    $detail = $product->resolveDetail();
                    $row = array_fill_keys(self::HEADERS, '');
                    $row = array_replace($row, [
                        'sku' => $product->sku, 'type' => $product->type->value, 'name' => $product->name,
                        'slug' => $product->slug, 'status' => $product->status->value, 'category_id' => $product->category_id,
                        'price' => number_format($product->price_cents / 100, 2, '.', ''),
                        'original_price' => $product->original_price_cents === null ? '' : number_format($product->original_price_cents / 100, 2, '.', ''),
                        'stock' => $product->stock_quantity, 'low_stock_threshold' => $product->low_stock_threshold,
                        'is_featured' => $product->is_featured ? '1' : '0', 'short_description' => $product->short_description,
                        'description' => $product->description, 'weight_grams' => $product->weight_grams,
                        'meta_title' => $product->meta_title, 'meta_description' => $product->meta_description,
                    ]);
                    if ($product->singleDetail !== null) {
                        $row = array_replace($row, ['detail_card_printing_id' => $product->singleDetail->card_printing_id, 'detail_condition_id' => $product->singleDetail->condition_id]);
                    }
                    if ($product->deck !== null) {
                        $row = array_replace($row, ['detail_format' => $product->deck->format, 'deck_cards' => json_encode($product->deck->deckCards->map(fn ($card): array => ['card_id' => $card->card_id, 'card_printing_id' => $card->card_printing_id, 'zone' => $card->zone->value, 'quantity' => $card->quantity])->all(), JSON_THROW_ON_ERROR)]);
                    }
                    if ($product->setDetail !== null) {
                        $row = array_replace($row, ['detail_card_set_id' => $product->setDetail->card_set_id, 'detail_includes_full_set' => $product->setDetail->includes_full_set ? '1' : '0', 'detail_notes' => $product->setDetail->notes]);
                    }
                    if ($product->sealedDetail !== null) {
                        $row = array_replace($row, ['detail_card_set_id' => $product->sealedDetail->card_set_id, 'detail_sealed_type' => $product->sealedDetail->sealed_type->value, 'detail_language_id' => $product->sealedDetail->language_id, 'detail_edition' => $product->sealedDetail->edition->value, 'detail_release_date' => $product->sealedDetail->release_date?->toDateString(), 'detail_manufacturer' => $product->sealedDetail->manufacturer]);
                    }
                    if ($product->lotDetail !== null) {
                        $row = array_replace($row, ['detail_card_count' => $product->lotDetail->card_count, 'detail_composition_description' => $product->lotDetail->composition_description, 'detail_condition_id' => $product->lotDetail->condition_id, 'detail_language_id' => $product->lotDetail->language_id, 'lot_items' => json_encode($product->lotItems->map(fn ($item): array => ['card_id' => $item->card_id, 'description' => $item->description, 'quantity' => $item->quantity])->all(), JSON_THROW_ON_ERROR)]);
                    }
                    if ($product->accessoryDetail !== null) {
                        $row = array_replace($row, ['detail_accessory_type' => $product->accessoryDetail->accessory_type->value, 'detail_brand' => $product->accessoryDetail->brand, 'detail_model' => $product->accessoryDetail->model, 'detail_color' => $product->accessoryDetail->color, 'detail_dimensions' => $product->accessoryDetail->dimensions]);
                    }
                    fputcsv($stream, array_values($row));
                }
            });
            fclose($stream);
        }, 'products-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
