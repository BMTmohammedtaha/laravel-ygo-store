<?php

namespace App\Actions\Products;

use App\Enums\ProductType;
use App\Models\DeckCard;
use App\Models\LotItem;
use App\Models\Product;
use App\Services\ActivityLogger;
use App\Services\Cards\CardArtworkService;
use Illuminate\Support\Facades\DB;

class UpdateProduct
{
    /** @param array<string, mixed> $data */
    public function handle(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $detail = (array) ($data['detail'] ?? []);
            $deckCards = (array) ($data['deck_cards'] ?? []);
            $lotItems = (array) ($data['lot_items'] ?? []);
            unset($data['detail'], $data['deck_cards'], $data['lot_items'], $data['type'], $data['initial_stock']);
            $product->fill($data)->save();

            match ($product->type) {
                ProductType::Single => $this->updateSingle($product, $detail),
                ProductType::Deck => $this->syncDeck($product, $detail, $deckCards),
                ProductType::Set => $product->setDetail()->update($detail),
                ProductType::Sealed => $product->sealedDetail()->update($detail),
                ProductType::Lot => $this->syncLot($product, $detail, $lotItems),
                ProductType::Accessory => $product->accessoryDetail()->update($detail),
            };

            app(ActivityLogger::class)->log('product.updated', 'Product updated', $product, ['fields' => array_keys($data)]);

            return $product->refresh();
        });
    }

    /** @param array<string, mixed> $detail */
    private function updateSingle(Product $product, array $detail): void
    {
        $artworkId = $detail['card_artwork_id'] ?? null;
        unset($detail['ygoprodeck_token'], $detail['ygoprodeck_artwork_key'], $detail['card_artwork_id']);
        $product->singleDetail()->update($detail);

        if ($artworkId === null || $artworkId === '') {
            return;
        }

        $product->load('singleDetail.cardPrinting.card');
        $card = $product->singleDetail?->cardPrinting?->card;
        if ($card !== null) {
            app(CardArtworkService::class)->select($card, (int) $artworkId);
        }
    }

    /**
     * @param  array<string, mixed>  $detail
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncDeck(Product $product, array $detail, array $rows): void
    {
        $product->deck()->update($detail);
        DeckCard::query()->where('deck_id', $product->id)->delete();
        foreach ($rows as $index => $row) {
            DeckCard::query()->create(['deck_id' => $product->id, 'sort_order' => $index] + $row);
        }
    }

    /**
     * @param  array<string, mixed>  $detail
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncLot(Product $product, array $detail, array $rows): void
    {
        $product->lotDetail()->update($detail);
        LotItem::query()->where('product_id', $product->id)->delete();
        foreach ($rows as $index => $row) {
            LotItem::query()->create(['product_id' => $product->id, 'sort_order' => $index] + $row);
        }
    }
}
