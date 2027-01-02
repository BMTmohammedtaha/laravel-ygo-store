<?php

namespace App\Actions\Products;

use App\Enums\CardAttribute;
use App\Enums\CardEdition;
use App\Enums\CardType;
use App\Enums\InventoryMovementType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Archetype;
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
use App\Services\Cards\CardArtworkService;
use App\Services\Cards\YgoProDeckCatalogService;
use App\Services\Inventory\InventoryService;
use App\Services\Products\ProductImageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BulkCreateProducts
{
    /**
     * @param  list<array<string, mixed>>  $rows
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
                    $cardName = (string) ($cardData['name'] ?? '');
                    if (trim($cardName) === '') {
                        throw new \Exception('YGOPRODeck did not return a card name.');
                    }

                    $archetypeId = null;
                    $archetypeName = trim((string) ($cardData['archetype'] ?? ''));
                    if ($archetypeName !== '') {
                        $archetype = Archetype::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($archetypeName)])->first()
                            ?? Archetype::query()->create(['name' => $archetypeName]);
                        $archetypeId = $archetype->id;
                    }

                    $attribute = isset($cardData['attribute']) ? CardAttribute::tryFrom(strtolower((string) $cardData['attribute'])) : null;
                    if (isset($cardData['attribute']) && $attribute === null) {
                        throw new \Exception('YGOPRODeck returned an unsupported card attribute.');
                    }

                    $artworkService = app(CardArtworkService::class);
                    $artworks = $artworkService->downloadProviderArtworks($cardData, $cardId);
                    $primaryArtwork = $artworks[0] ?? null;

                    $levelOrRank = isset($cardData['level']) ? (int) $cardData['level'] : null;
                    $isXyz = str_contains(strtolower((string) ($cardData['type'] ?? '')), 'xyz');
                    $cardValues = [
                        'name' => $cardName,
                        'card_type' => $cardType,
                        'monster_type' => $cardData['race'] ?? null,
                        'attribute' => $attribute,
                        'level' => $isXyz ? null : $levelOrRank,
                        'rank' => $isXyz ? $levelOrRank : null,
                        'link_rating' => $cardData['linkval'] ?? null,
                        'scale' => $cardData['scale'] ?? null,
                        'link_markers' => $cardData['linkmarkers'] ?? null,
                        'atk' => $cardData['atk'] ?? null,
                        'def' => $cardData['def'] ?? null,
                        'archetype_id' => $archetypeId,
                        'card_text' => $cardData['desc'] ?? null,
                        'image_path' => $primaryArtwork['path'] ?? null,
                        'image_thumb_path' => $primaryArtwork['thumb_path'] ?? null,
                        'image_source_url' => $primaryArtwork['source_url'] ?? null,
                    ];

                    $card = Card::query()->where('ygoprodeck_id', $cardId)->lockForUpdate()->first()
                        ?? Card::query()->where('search_name', mb_strtolower($cardName))
                            ->where('card_type', $cardType)->lockForUpdate()->first();

                    if ($card === null) {
                        $card = Card::query()->create([
                            'ygoprodeck_id' => $cardId,
                            'slug' => Card::generateUniqueSlug($cardName),
                            'status' => Card::STATUS_ACTIVE,
                        ] + $cardValues);
                    } else {
                        $card->ygoprodeck_id ??= $cardId;
                        foreach ($cardValues as $field => $value) {
                            if (in_array($field, ['image_source_url', 'image_path', 'image_thumb_path'], true)) {
                                continue;
                            }
                            if ($value !== null && $card->{$field} === null) {
                                $card->{$field} = $value;
                            }
                        }
                        $card->save();
                    }

                    $artworkService->sync($card, $artworks, preserveExistingPrimary: true);

                    $language = $this->findLanguage($parsed['language']);

                    $setName = trim((string) ($printingData['set_name'] ?? ''));
                    if ($setName === '') {
                        throw new \Exception('YGOPRODeck did not return a set name.');
                    }
                    $set = CardSet::query()->where('code', $parsed['prefix'])->lockForUpdate()->first();
                    if ($set === null) {
                        $set = CardSet::query()->create([
                            'name' => $setName,
                            'slug' => CardSet::generateUniqueSlug($setName),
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

                    if (ProductSingleDetail::query()
                        ->where('card_printing_id', $cardPrinting->id)
                        ->where('condition_id', $condition->id)
                        ->exists()) {
                        throw new \Exception('A listing already exists for this printing and condition.');
                    }

                    $name = $data['name'] !== '' ? $data['name'] : $cardName;
                    $sku = $this->generateSku();

                    $product = Product::query()->create([
                        'type' => ProductType::Single,
                        'name' => $name,
                        'search_name' => mb_strtolower($name),
                        'slug' => Product::generateUniqueSlug($name),
                        'sku' => $sku,
                        'price_cents' => $data['price_cents'],
                        'status' => $data['status'],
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
                        app(ProductImageService::class)->storeFromUrl($product, $data['image_url']);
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

    private function findLanguage(string $code): Language
    {
        $language = Language::query()->whereRaw('LOWER(code) = ?', [mb_strtolower($code)])->first();
        if ($language !== null) {
            return $language;
        }

        $fallback = Language::query()->whereRaw('LOWER(code) = ?', ['en'])->first();
        if ($fallback !== null) {
            return $fallback;
        }

        throw new \Exception('Language '.$code.' is not configured and the default EN language is missing.');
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

    private function cardType(string $providerType, string $frame): CardType
    {
        $type = strtolower($providerType);

        return match (true) {
            str_contains($type, 'spell') => CardType::Spell,
            str_contains($type, 'trap') => CardType::Trap,
            str_contains($type, 'link') => CardType::LinkMonster,
            str_contains($type, 'xyz') => CardType::XyzMonster,
            str_contains($type, 'synchro') => CardType::SynchroMonster,
            str_contains($type, 'fusion') => CardType::FusionMonster,
            str_contains($type, 'ritual') => CardType::RitualMonster,
            str_contains($type, 'normal monster') => CardType::NormalMonster,
            in_array($frame, ['normal'], true) => CardType::NormalMonster,
            default => CardType::EffectMonster,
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

        if (preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $price) !== 1) {
            throw new \Exception('Price must be a valid amount.');
        }

        [$whole, $fraction] = array_pad(explode('.', $price, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
