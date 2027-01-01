<?php

namespace App\Actions\Products;

use App\Enums\CardEdition;
use App\Enums\InventoryMovementType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Card;
use App\Models\CardCondition;
use App\Models\CardPrinting;
use App\Models\CardRarity;
use App\Models\CardSet;
use App\Models\Language;
use App\Models\Product;
use App\Models\ProductSingleDetail;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Cards\YgoProDeckCatalogService;
use App\Services\Images\RemoteImageImporter;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BulkCreateProducts
{
    /**
     * @param list<array<string, mixed>> $rows
     * @return array{created: list<array<string, mixed>>, errors: array<string, mixed>}
     */
    public function handle(array $rows, User $user): array
    {
        $errors = [];
        $resolved = [];

        foreach ($rows as $index => $row) {
            $base = 'rows.'.$index.'.';

            try {
                $printingCode = trim((string) ($row['printing_code'] ?? ''));
                if ($printingCode === '') {
                    throw new \Exception('Printing code is required.');
                }

                $price = $this->toCents((string) ($row['price'] ?? ''));
                if ($price < 0) {
                    throw new \Exception('Price must be zero or greater.');
                }

                $status = (string) ($row['status'] ?? ProductStatus::Draft->value);
                if (! in_array($status, ProductStatus::values(), true)) {
                    throw new \Exception('Invalid status.');
                }

                $quantity = (int) ($row['quantity'] ?? 0);
                if ($quantity < 0) {
                    throw new \Exception('Quantity must be zero or greater.');
                }

                $imageUrl = trim((string) ($row['image_url'] ?? ''));
                if ($imageUrl !== '' && ! filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                    throw new \Exception('Image URL must be a valid URL.');
                }

                $resolution = app(YgoProDeckCatalogService::class)->resolvePrintingCode($printingCode);

                $resolved[$index] = [
                    'printing_code' => $printingCode,
                    'name' => trim((string) ($row['name'] ?? '')),
                    'price_cents' => $price,
                    'status' => $status,
                    'quantity' => $quantity,
                    'image_url' => $imageUrl,
                    'resolution' => $resolution,
                ];
            } catch (\Throwable $e) {
                $errors[$base.'printing_code'] = $e->getMessage();
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $created = [];

        DB::transaction(function () use ($resolved, $user, &$created): void {
            $condition = $this->defaultCondition();

            foreach ($resolved as $index => $data) {
                $rowNumber = $index + 1;
                $base = 'rows.'.$index.'.';
                $resolution = $data['resolution'];
                $cardData = $resolution['card'];
                $printingData = $resolution['printing'];
                $parsed = $resolution['parsed'];

                try {
                    $cardId = (int) ($cardData['id'] ?? 0);
                    if ($cardId < 1) {
                        throw new \Exception('YGOPRODeck did not return a valid card ID.');
                    }

                    $cardType = $this->cardType(
                        (string) ($cardData['type'] ?? ''),
                        (string) ($cardData['frameType'] ?? ''),
                    );

                    $card = Card::query()->where('ygoprodeck_id', $cardId)->lockForUpdate()->first()
                        ?? Card::query()->where('search_name', mb_strtolower((string) ($cardData['name'] ?? '')))
                            ->where('card_type', $cardType)->lockForUpdate()->first();

                    if ($card === null) {
                        $card = Card::query()->create([
                            'ygoprodeck_id' => $cardId,
                            'name' => (string) ($cardData['name'] ?? ''),
                            'search_name' => mb_strtolower((string) ($cardData['name'] ?? '')),
                            'slug' => Product::generateUniqueSlug((string) ($cardData['name'] ?? '')),
                            'card_type' => $cardType,
                            'card_text' => $cardData['desc'] ?? null,
                            'image_source_url' => data_get($cardData, 'card_images.0.image_url'),
                            'status' => ProductStatus::Draft,
                        ]);
                    }

                    $language = Language::query()->where('code', $parsed['language'])->first();
                    if ($language === null) {
                        $language = Language::query()->where('code', 'EN')->firstOrFail();
                    }

                    $setName = trim((string) ($printingData['set_name'] ?? ''));
                    $set = CardSet::query()->where('code', $parsed['prefix'])->lockForUpdate()->first();
                    if ($set === null) {
                        $set = CardSet::query()->create([
                            'name' => $setName,
                            'slug' => Product::generateUniqueSlug($setName),
                            'code' => $parsed['prefix'],
                            'is_active' => true,
                        ]);
                    }

                    $rarityName = trim((string) ($printingData['set_rarity'] ?? $printingData['rarity'] ?? ''));
                    if ($rarityName === '') {
                        throw new \Exception('YGOPRODeck did not return a printing rarity.');
                    }
                    $rarity = CardRarity::query()->firstOrCreate(['name' => $rarityName]);

                    $edition = CardEdition::Unlimited;

                    $setCode = strtoupper($parsed['prefix'].'-'.$parsed['language'].$parsed['number']);

                    $cardPrinting = CardPrinting::query()
                        ->where('card_set_id', $set->id)
                        ->where('card_number', $parsed['number'])
                        ->where('rarity_id', $rarity->id)
                        ->where('language_id', $language->id)
                        ->where('edition', $edition)
                        ->lockForUpdate()->first();

                    if ($cardPrinting !== null && (int) $cardPrinting->card_id !== (int) $card->id) {
                        throw new \Exception('This printing is already linked to another card.');
                    }

                    if ($cardPrinting === null) {
                        $cardPrinting = CardPrinting::query()->create([
                            'card_id' => $card->id,
                            'card_set_id' => $set->id,
                            'set_code' => $setCode,
                            'card_number' => $parsed['number'],
                            'rarity_id' => $rarity->id,
                            'language_id' => $language->id,
                            'edition' => $edition,
                        ]);
                    }

                    $name = $data['name'] !== '' ? $data['name'] : (string) ($cardData['name'] ?? '');
                    $sku = $this->generateSku();

                    $product = Product::query()->create([
                        'type' => ProductType::Single,
                        'name' => $name,
                        'search_name' => mb_strtolower($name),
                        'slug' => Product::generateUniqueSlug($name),
                        'sku' => $sku,
                        'price_cents' => $data['price_cents'],
                        'status' => $data['status'],
                        'stock_quantity' => 0,
                        'owner_id' => $user->isAdmin() ? null : $user->id,
                    ]);

                    ProductSingleDetail::query()->create([
                        'product_id' => $product->id,
                        'card_printing_id' => $cardPrinting->id,
                        'condition_id' => $condition->id,
                    ]);

                    if ($data['quantity'] > 0) {
                        app(InventoryService::class)->setStock(
                            $product,
                            $data['quantity'],
                            InventoryMovementType::Initial,
                            'Bulk product creation',
                            null,
                            $user,
                        );
                    }

                    if ($data['image_url'] !== '') {
                        app(RemoteImageImporter::class)->store(
                            $data['image_url'],
                            'products/'.$product->ulid,
                            $base.'image_url',
                        );
                    }

                    $created[] = [
                        'row' => $rowNumber,
                        'ulid' => $product->ulid,
                        'name' => $product->name,
                        'sku' => $product->sku,
                    ];
                } catch (\Throwable $e) {
                    throw ValidationException::withMessages([
                        $base.'printing_code' => $e->getMessage(),
                    ]);
                }
            }

            app(ActivityLogger::class)->log(
                'product.bulk_created',
                'Bulk product creation',
                null,
                ['count' => count($created), 'user_id' => $user->id],
            );
        });

        return ['created' => $created, 'errors' => []];
    }

    private function defaultCondition(): CardCondition
    {
        return CardCondition::query()->orderBy('sort_order')->first()
            ?? CardCondition::query()->create([
                'name' => 'Near Mint',
                'slug' => 'near-mint',
                'abbreviation' => 'NM',
                'sort_order' => 1,
            ]);
    }

    private function cardType(string $providerType, string $frame): string
    {
        $type = strtolower($providerType);

        return match (true) {
            str_contains($type, 'spell') => 'spell',
            str_contains($type, 'trap') => 'trap',
            str_contains($type, 'link') => 'link_monster',
            str_contains($type, 'xyz') => 'xyz_monster',
            str_contains($type, 'synchro') => 'synchro_monster',
            str_contains($type, 'fusion') => 'fusion_monster',
            str_contains($type, 'ritual') => 'ritual_monster',
            str_contains($type, 'normal monster') => 'normal_monster',
            in_array($frame, ['normal'], true) => 'normal_monster',
            default => 'effect_monster',
        };
    }

    private function generateSku(): string
    {
        do {
            $sku = 'YGO-'.Str::upper(Str::random(10));
        } while (Product::withTrashed()->where('sku', $sku)->exists());

        return $sku;
    }

    private function toCents(string $price): int
    {
        $price = trim($price);
        if ($price === '') {
            return 0;
        }

        return (int) round((float) $price * 100);
    }
}
