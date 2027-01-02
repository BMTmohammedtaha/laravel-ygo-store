<?php

namespace App\Actions\Products;

use App\Enums\InventoryMovementType;
use App\Enums\ProductType;
use App\Models\AccessoryDetail;
use App\Models\Archetype;
use App\Models\CardPrinting;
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
use App\Services\Cards\CardArtworkService;
use App\Services\Cards\YgoProDeckCatalogService;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
                ProductType::Single => $this->createSingle($product, $typeData, $user),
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

    /** @param array<string, mixed> $detail */
    private function createSingle(Product $product, array $detail, ?User $user): void
    {
        $selectionToken = trim((string) ($detail['ygoprodeck_token'] ?? ''));
        $artworkKey = trim((string) ($detail['ygoprodeck_artwork_key'] ?? ''));
        $artworkId = $detail['card_artwork_id'] ?? null;
        $hasArtworkId = $artworkId !== null && $artworkId !== '';
        if ($selectionToken !== '' && $hasArtworkId) {
            throw ValidationException::withMessages(['detail.card_artwork_id' => 'Choose either a staged YGOPRODeck artwork or an existing card artwork, not both.']);
        }
        if ($selectionToken === '' && $artworkKey !== '') {
            throw ValidationException::withMessages(['detail.ygoprodeck_artwork_key' => 'Search for a YGOPRODeck card before choosing an artwork.']);
        }
        $printing = $selectionToken === ''
            ? CardPrinting::query()->findOrFail((int) $detail['card_printing_id'])
            : app(YgoProDeckCatalogService::class)->persist(
                $selectionToken,
                $user === null ? 0 : (int) $user->id,
                $artworkKey === '' ? null : $artworkKey,
            );
        $printingId = (int) $printing->id;
        if (ProductSingleDetail::query()->where('card_printing_id', $printingId)->where('condition_id', (int) $detail['condition_id'])->exists()) {
            throw ValidationException::withMessages(['detail.condition_id' => 'A listing already exists for this printing and condition. Choose another condition or printing.']);
        }
        if ($hasArtworkId) {
            $printing->loadMissing('card');
            app(CardArtworkService::class)->select($printing->card, (int) $artworkId);
        }
        $archetypeId = $detail['archetype_id'] ?? null;
        $newArchetypeName = trim((string) ($detail['new_archetype_name'] ?? ''));
        unset(
            $detail['archetype_id'],
            $detail['new_archetype_name'],
            $detail['ygoprodeck_token'],
            $detail['ygoprodeck_artwork_key'],
            $detail['card_artwork_id'],
        );

        ProductSingleDetail::query()->create([
            'product_id' => $product->id,
            'card_printing_id' => $printingId,
            'condition_id' => $detail['condition_id'],
        ]);

        if ($archetypeId === null && $newArchetypeName === '') {
            return;
        }

        $printing->loadMissing('card');
        if ($newArchetypeName !== '') {
            $normalized = $this->normalizeArchetypeName($newArchetypeName);
            $archetype = Archetype::query()->lockForUpdate()->get()->first(
                fn (Archetype $item): bool => $this->normalizeArchetypeName($item->name) === $normalized,
            );
            $archetype ??= Archetype::query()->create(['name' => $newArchetypeName]);
            $archetypeId = $archetype->id;
        }

        $printing->card->update(['archetype_id' => $archetypeId]);
    }

    private function normalizeArchetypeName(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name) ?? $name));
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
