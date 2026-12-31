<?php

namespace App\Actions\Products;

use App\Enums\InventoryMovementType;
use App\Enums\ProductType;
use App\Models\AccessoryDetail;
use App\Models\Deck;
use App\Models\DeckCard;
use App\Models\LotDetail;
use App\Models\LotItem;
use App\Models\Product;
use App\Models\ProductSetDetail;
use App\Models\ProductSingleDetail;
use App\Models\SealedProductDetail;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;

class CreateProduct
{
    /** @param array<string, mixed> $data */
    public function handle(array $data, ?User $user = null): Product
    {
        return DB::transaction(function () use ($data, $user): Product {
            $initialStock = (int) ($data['initial_stock'] ?? 0);
            $typeData = (array) ($data['detail'] ?? []);
            $deckCards = (array) ($data['deck_cards'] ?? []);
            $lotItems = (array) ($data['lot_items'] ?? []);
            unset($data['initial_stock'], $data['detail'], $data['deck_cards'], $data['lot_items']);
            $product = new Product($data);
            $product->stock_quantity = 0;
            $product->save();

            $detail = $data['type'];
            // Detail payload is removed from common fields before Product construction.
            match (ProductType::from($detail)) {
                ProductType::Single => ProductSingleDetail::query()->create([
                    'product_id' => $product->id,
                    'card_printing_id' => $typeData['card_printing_id'],
                    'condition_id' => $typeData['condition_id'],
                ]),
                ProductType::Deck => $this->createDeck($product, $typeData, $deckCards),
                ProductType::Set => ProductSetDetail::query()->create(['product_id' => $product->id] + $typeData),
                ProductType::Sealed => SealedProductDetail::query()->create(['product_id' => $product->id] + $typeData),
                ProductType::Lot => $this->createLot($product, $typeData, $lotItems),
                ProductType::Accessory => AccessoryDetail::query()->create(['product_id' => $product->id] + $typeData),
            };

            if ($initialStock > 0) {
                app(InventoryService::class)->setStock($product, $initialStock, InventoryMovementType::Initial, 'Initial product stock', $product, $user);
            }

            app(ActivityLogger::class)->log('product.created', 'Product created', $product, ['type' => $product->type->value, 'sku' => $product->sku]);

            return $product->load(['singleDetail', 'deck.deckCards', 'setDetail', 'sealedDetail', 'lotDetail', 'accessoryDetail']);
        });
    }

    /**
     * @param  array<string, mixed>  $detail
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function createDeck(Product $product, array $detail, array $rows): void
    {
        Deck::query()->create(['product_id' => $product->id] + $detail);
        foreach ($rows as $index => $row) {
            DeckCard::query()->create(['deck_id' => $product->id, 'sort_order' => $index] + $row);
        }
    }

    /**
     * @param  array<string, mixed>  $detail
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function createLot(Product $product, array $detail, array $rows): void
    {
        LotDetail::query()->create(['product_id' => $product->id] + $detail);
        foreach ($rows as $index => $row) {
            LotItem::query()->create(['product_id' => $product->id, 'sort_order' => $index] + $row);
        }
    }
}
