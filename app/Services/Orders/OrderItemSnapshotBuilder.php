<?php

namespace App\Services\Orders;

use App\Models\Product;
use App\Models\ProductImage;

class OrderItemSnapshotBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function handle(Product $product): array
    {
        return $this->build($product);
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Product $product): array
    {
        $product->loadMissing([
            'images', 'singleDetail.cardPrinting.card', 'singleDetail.cardPrinting.set',
            'singleDetail.cardPrinting.rarity', 'singleDetail.cardPrinting.language',
            'singleDetail.condition', 'deck.deckCards.card', 'deck.deckCards.cardPrinting',
            'setDetail.cardSet', 'sealedDetail.cardSet', 'sealedDetail.language',
            'lotDetail.condition', 'lotDetail.language', 'lotItems.card', 'accessoryDetail',
        ]);

        $image = $product->images->first(fn (ProductImage $image): bool => (bool) $image->is_primary)
            ?? $product->images->first();
        $imagePath = $image->path ?? $product->singleDetail?->cardPrinting?->card?->image_path;

        $snapshot = [
            'product_type' => $product->type->value,
            'image_path' => $imagePath,
            'product_status' => $product->status->value,
            'release_date' => $product->release_date?->toDateString(),
        ];

        return array_merge($snapshot, match ($product->type->value) {
            'single' => $this->single($product),
            'deck' => $this->deck($product),
            'set' => $this->setProduct($product),
            'sealed' => $this->sealed($product),
            'lot' => $this->lot($product),
            'accessory' => $this->accessory($product),
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function single(Product $product): array
    {
        $detail = $product->singleDetail;
        $printing = $detail?->cardPrinting;
        $card = $printing?->card;

        return [
            'card_name' => $card?->name,
            'card_slug' => $card?->slug,
            'card_type' => $card?->card_type->value,
            'attribute' => $card?->attribute?->value,
            'level' => $card?->level,
            'rank' => $card?->rank,
            'link_rating' => $card?->link_rating,
            'atk' => $card?->atk,
            'def' => $card?->def,
            'set_name' => $printing?->set?->name,
            'set_code' => $printing?->set?->code,
            'set_code_printing' => $printing?->set_code,
            'card_number' => $printing?->card_number,
            'rarity' => $printing?->rarity?->name,
            'edition' => $printing?->edition?->value,
            'language' => $printing?->language?->name,
            'condition' => $detail?->condition?->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function deck(Product $product): array
    {
        $deck = $product->deck;
        $zones = ['main' => [], 'extra' => [], 'side' => []];

        foreach ($deck->deckCards ?? [] as $row) {
            $zone = $row->zone->value;

            if (array_key_exists($zone, $zones)) {
                $zones[$zone][] = [
                    'name' => $row->card?->name,
                    'set_code' => $row->cardPrinting?->set_code,
                    'quantity' => (int) $row->quantity,
                ];
            }
        }

        return [
            'format' => $deck?->format,
            'zones' => $zones,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function setProduct(Product $product): array
    {
        $detail = $product->setDetail;
        $set = $detail?->cardSet;

        return [
            'card_set_name' => $set?->name,
            'card_set_code' => $set?->code,
            'includes_full_set' => (bool) ($detail->includes_full_set ?? false),
            'notes' => $detail?->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sealed(Product $product): array
    {
        $detail = $product->sealedDetail;

        return [
            'sealed_type' => $detail?->sealed_type?->value,
            'set_name' => $detail?->cardSet?->name,
            'language' => $detail?->language?->name,
            'edition' => $detail?->edition?->value,
            'release_date' => $detail?->release_date?->toDateString(),
            'manufacturer' => $detail?->manufacturer,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lot(Product $product): array
    {
        $detail = $product->lotDetail;

        return [
            'card_count' => $detail?->card_count,
            'composition_description' => $detail?->composition_description,
            'condition' => $detail?->condition?->name,
            'language' => $detail?->language?->name,
            'items' => $product->lotItems->map(fn ($item): array => [
                'card_name' => $item->card?->name,
                'description' => $item->description,
                'quantity' => (int) $item->quantity,
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function accessory(Product $product): array
    {
        $detail = $product->accessoryDetail;

        return [
            'accessory_type' => $detail?->accessory_type?->value,
            'brand' => $detail?->brand,
            'model' => $detail?->model,
            'color' => $detail?->color,
            'dimensions' => $detail?->dimensions,
        ];
    }
}
