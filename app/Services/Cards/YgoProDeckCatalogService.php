<?php

namespace App\Services\Cards;

use App\Enums\CardAttribute;
use App\Enums\CardEdition;
use App\Enums\CardType;
use App\Models\Archetype;
use App\Models\Card;
use App\Models\CardPrinting;
use App\Models\CardRarity;
use App\Models\CardSet;
use App\Models\Language;
use App\Models\ProductSingleDetail;
use App\Models\User;
use App\Services\PrintingCodeParser;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class YgoProDeckCatalogService
{
    public function __construct(
        private readonly YgoProDeckClient $client,
        private readonly CardArtworkService $artworks,
        private readonly PrintingCodeParser $parser,
    ) {}

    /** @return list<array<string, mixed>> */
    public function search(string $mode, string $query, ?User $user = null): array
    {
        return array_values(collect($this->client->search($mode, $query))
            ->filter(fn (array $card): bool => isset($card['id'], $card['name']))
            ->take(20)
            ->map(function (array $card) use ($user): array {
                $cardType = $this->cardType((string) ($card['type'] ?? ''), (string) ($card['frameType'] ?? ''));
                $local = Card::query()->where('ygoprodeck_id', (int) $card['id'])->first()
                    ?? Card::query()->where('search_name', mb_strtolower((string) $card['name']))->where('card_type', $cardType)->first();
                $printings = isset($card['_matched_printing'])
                    ? [$card['_matched_printing']]
                    : (array) ($card['card_sets'] ?? []);

                return [
                    'id' => (int) $card['id'],
                    'name' => (string) $card['name'],
                    'type' => (string) ($card['type'] ?? ''),
                    'archetype' => $card['archetype'] ?? null,
                    'description' => $card['desc'] ?? null,
                    'local_card_exists' => $local !== null,
                    'local_listings' => $local === null ? [] : $this->localListings($local, $user),
                    'printings' => collect($printings)->filter(fn (array $row): bool => isset($row['set_code'], $row['set_name']))
                        ->take(60)->map(fn ($printing): array => [
                            'set_code' => strtoupper((string) $printing['set_code']),
                            'set_name' => (string) $printing['set_name'],
                            'rarity' => (string) ($printing['set_rarity'] ?? $printing['rarity'] ?? ''),
                            'rarity_code' => (string) ($printing['set_rarity_code'] ?? ''),
                        ])->values()->all(),
                ];
            })->values()->all());
    }

    /**
     * Resolve a flexible printing code (SDK-EN009, SDK-009, SDK-FR009) to YGOPRODeck
     * card and printing data. Returns card data, matched printing, and parsed parts.
     *
     * @return array{card: array<string, mixed>, printing: array<string, mixed>, parsed: array{prefix: string, language: string, number: string}}
     */
    public function resolvePrintingCode(string $code): array
    {
        $parsed = $this->parser->parse($code);
        $apiCode = $parsed['prefix'].'-EN'.$parsed['number'];

        $cards = $this->client->search('code', $apiCode);
        if ($cards === []) {
            throw ValidationException::withMessages([
                'printing_code' => 'No card found for printing code '.$code.' in YGOPRODeck.',
            ]);
        }

        $targetNumber = $parsed['number'];
        foreach ($cards as $card) {
            $matched = $card['_matched_printing'] ?? null;
            if (! is_array($matched)) {
                continue;
            }
            $setCode = strtoupper((string) ($matched['set_code'] ?? ''));
            if (preg_match('/^([A-Z0-9]+)-(?:EN|FR|DE|IT|PT|ES|JA|KO)?([A-Z0-9]+)$/', $setCode, $matches) === 1
                && $matches[1] === $parsed['prefix']
                && $matches[2] === $targetNumber) {
                return ['card' => $this->withAllArtworks($card), 'printing' => $matched, 'parsed' => $parsed];
            }
        }

        throw ValidationException::withMessages([
            'printing_code' => 'Printing code '.$code.' could not be matched to a YGOPRODeck printing.',
        ]);
    }

    /** @return array<string, mixed> */
    public function stage(
        int $userId,
        int $cardId,
        string $providerSetCode,
        string $localSetCode,
        int $languageId,
        string $edition,
    ): array {
        $card = $this->client->cardById($cardId);
        if ($card === null) {
            throw ValidationException::withMessages(['detail.ygoprodeck_card_id' => 'The selected card could not be found. Search again.']);
        }
        $card = $this->withAllArtworks($card);
        $providerCode = strtoupper(trim($providerSetCode));
        $printing = collect((array) ($card['card_sets'] ?? []))->first(
            fn ($row): bool => is_array($row) && strtoupper((string) ($row['set_code'] ?? '')) === $providerCode,
        );
        if (! is_array($printing)) {
            throw ValidationException::withMessages(['detail.ygoprodeck_set_code' => 'The selected printing is no longer available from YGOPRODeck. Search again.']);
        }

        $providerParts = $this->parseSetCode($providerCode);
        $localParts = $this->parseSetCode($localSetCode);
        if ($providerParts['prefix'] !== $localParts['prefix'] || $providerParts['number'] !== $localParts['number']) {
            throw ValidationException::withMessages(['detail.ygoprodeck_set_code' => 'The selected local set code does not match the API printing.']);
        }

        $language = Language::query()->find($languageId);
        if ($language === null || strtolower($language->code) !== strtolower($localParts['language'])) {
            throw ValidationException::withMessages(['detail.language_id' => 'The selected language does not match the printing code.']);
        }
        $editionEnum = CardEdition::tryFrom($edition);
        if ($editionEnum === null) {
            throw ValidationException::withMessages(['detail.edition' => 'Choose a valid card edition.']);
        }

        $token = (string) Str::uuid();
        try {
            $setMeta = collect($this->client->cardSets())->first(fn (array $row): bool => mb_strtolower(trim((string) ($row['set_name'] ?? ''))) === mb_strtolower(trim((string) ($printing['set_name'] ?? '')))
                && strtoupper((string) ($row['set_code'] ?? '')) === $providerParts['prefix']);
        } catch (\Throwable) {
            $setMeta = null;
        }
        $local = Card::query()->where('ygoprodeck_id', $cardId)->first()
            ?? Card::query()->where('search_name', mb_strtolower((string) $card['name']))
                ->where('card_type', $this->cardType((string) ($card['type'] ?? ''), (string) ($card['frameType'] ?? '')))->first();
        $artworks = $this->artworks->downloadProviderArtworks($card, $cardId);
        $selectedArtworkKey = $this->artworks->defaultKey($local, $artworks);
        $selectedArtwork = $this->artworks->findArtwork($artworks, $selectedArtworkKey);
        $imagePath = $selectedArtwork['path'] ?? $local?->image_path;
        $imageThumbPath = $selectedArtwork['thumb_path'] ?? $local?->image_thumb_path;
        $imageSourceUrl = $selectedArtwork['source_url'] ?? $local?->image_source_url;

        $selection = [
            'user_id' => $userId,
            'card' => $card,
            'printing' => $printing,
            'set_meta' => is_array($setMeta) ? $setMeta : null,
            'provider_set_code' => $providerCode,
            'local_set_code' => strtoupper(trim($localSetCode)),
            'language_id' => $languageId,
            'edition' => $editionEnum->value,
            'image_path' => $imagePath,
            'image_thumb_path' => $imageThumbPath,
            'image_source_url' => $imageSourceUrl,
            'artworks' => $artworks,
            'selected_artwork_key' => $selectedArtworkKey,
        ];
        Cache::put($this->cacheKey($token), $selection, now()->addHours(2));

        return [
            'token' => $token,
            'name' => (string) $card['name'],
            'description' => (string) ($card['desc'] ?? ''),
            'image_path' => $imagePath,
            'image_thumb_path' => $imageThumbPath,
            'image_source_url' => $imageSourceUrl,
            'artworks' => $this->artworkPayload($artworks, $selectedArtworkKey),
            'selected_artwork_key' => $selectedArtworkKey,
            'card_type' => $this->cardType((string) ($card['type'] ?? ''), (string) ($card['frameType'] ?? ''))->value,
            'monster_type' => $card['race'] ?? null,
            'attribute' => isset($card['attribute']) ? strtolower((string) $card['attribute']) : null,
            'archetype' => $card['archetype'] ?? null,
            'printing' => [
                'set_code' => strtoupper(trim($localSetCode)),
                'set_name' => (string) $printing['set_name'],
                'rarity' => (string) ($printing['set_rarity'] ?? $printing['rarity'] ?? ''),
                'language' => strtoupper($language->code),
                'edition' => $editionEnum->value,
            ],
            'local_card_exists' => $local !== null,
            'local_listings' => $local === null ? [] : $this->localListings($local, User::query()->find($userId)),
        ];
    }

    /** Persist the staged card and printing inside the caller's product transaction. */
    public function persist(string $token, int $userId, ?string $artworkKey = null): CardPrinting
    {
        $selection = Cache::get($this->cacheKey($token));
        if (! is_array($selection) || (int) ($selection['user_id'] ?? 0) !== $userId) {
            throw ValidationException::withMessages(['detail.ygoprodeck_token' => 'The card lookup expired. Search and select the card again.']);
        }

        /** @var list<array{key: string, provider_artwork_id: int|null, source_url: string, path: string, thumb_path: string}> $artworks */
        $artworks = is_array($selection['artworks'] ?? null) ? array_values($selection['artworks']) : [];
        $selectedKey = is_string($selection['selected_artwork_key'] ?? null) ? $selection['selected_artwork_key'] : null;
        $suppliedKey = $artworkKey === null ? null : trim($artworkKey);
        if ($suppliedKey !== null && $suppliedKey !== '') {
            if ($this->artworks->findArtwork($artworks, $suppliedKey) === null) {
                throw ValidationException::withMessages(['detail.ygoprodeck_artwork_key' => 'Choose a valid artwork for this card.']);
            }
            $selectedKey = $suppliedKey;
        }
        $selectedArtwork = $this->artworks->findArtwork($artworks, $selectedKey);
        if ($artworks !== [] && $selectedArtwork === null) {
            $selectedKey = $artworks[0]['key'];
            $selectedArtwork = $this->artworks->findArtwork($artworks, $selectedKey);
        }
        $imagePath = $selectedArtwork['path'] ?? ($selection['image_path'] ?? null);
        $imageThumbPath = $selectedArtwork['thumb_path'] ?? ($selection['image_thumb_path'] ?? null);
        $imageSourceUrl = $selectedArtwork['source_url'] ?? null;

        $data = $selection['card'];
        $cardId = (int) $data['id'];
        $type = $this->cardType((string) ($data['type'] ?? ''), (string) ($data['frameType'] ?? ''));
        $card = Card::query()->where('ygoprodeck_id', $cardId)->lockForUpdate()->first()
            ?? Card::query()->where('search_name', mb_strtolower((string) $data['name']))->where('card_type', $type)->lockForUpdate()->first();

        $archetypeId = null;
        $archetypeName = trim((string) ($data['archetype'] ?? ''));
        if ($archetypeName !== '') {
            $archetype = Archetype::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($archetypeName)])->first()
                ?? Archetype::query()->create(['name' => $archetypeName]);
            $archetypeId = $archetype->id;
        }

        $attribute = isset($data['attribute']) ? CardAttribute::tryFrom(strtolower((string) $data['attribute'])) : null;
        if (isset($data['attribute']) && $attribute === null) {
            throw ValidationException::withMessages(['detail.ygoprodeck_card_id' => 'This card has an attribute the store does not support.']);
        }
        $levelOrRank = isset($data['level']) ? (int) $data['level'] : null;
        $cardValues = [
            'name' => (string) $data['name'], 'card_type' => $type,
            'monster_type' => $data['race'] ?? null, 'attribute' => $attribute,
            'level' => str_contains(strtolower((string) ($data['type'] ?? '')), 'xyz') ? null : $levelOrRank,
            'rank' => str_contains(strtolower((string) ($data['type'] ?? '')), 'xyz') ? $levelOrRank : null,
            'link_rating' => $data['linkval'] ?? null, 'atk' => $data['atk'] ?? null, 'def' => $data['def'] ?? null,
            'scale' => $data['scale'] ?? null, 'link_markers' => $data['linkmarkers'] ?? null,
            'archetype_id' => $archetypeId, 'card_text' => $data['desc'] ?? null,
            'image_source_url' => $imageSourceUrl,
            'image_path' => $imagePath,
            'image_thumb_path' => $imageThumbPath,
        ];
        if ($card === null) {
            $card = Card::query()->create(['ygoprodeck_id' => $cardId] + $cardValues);
        } else {
            $card->ygoprodeck_id ??= $cardId;
            foreach ($cardValues as $field => $value) {
                $isProviderImage = in_array($field, ['image_source_url', 'image_path', 'image_thumb_path'], true);
                if ($value !== null && ($isProviderImage || $card->{$field} === null)) {
                    $card->{$field} = $value;
                }
            }
            $card->save();
        }

        $this->artworks->sync($card, $artworks, $selectedKey, preserveExistingPrimary: false);

        $providerPrint = $selection['printing'];
        $localParts = $this->parseSetCode((string) $selection['local_set_code']);
        $setName = trim((string) ($providerPrint['set_name'] ?? ''));
        $set = CardSet::query()->where('code', $localParts['prefix'])->lockForUpdate()->first();
        if ($set !== null && mb_strtolower(trim($set->name)) !== mb_strtolower($setName)) {
            throw ValidationException::withMessages(['detail.ygoprodeck_set_code' => 'This set code conflicts with a different set already in the catalog.']);
        }
        $setMeta = is_array($selection['set_meta'] ?? null) ? $selection['set_meta'] : [];
        $set ??= CardSet::query()->create([
            'name' => $setName,
            'code' => $localParts['prefix'],
            'release_date' => $setMeta['tcg_date'] ?? null,
            'total_cards' => min(65535, max(0, (int) ($setMeta['num_of_cards'] ?? 0))),
            'is_active' => true,
        ]);

        $rarityName = trim((string) ($providerPrint['set_rarity'] ?? $providerPrint['rarity'] ?? ''));
        if ($rarityName === '') {
            throw ValidationException::withMessages(['detail.ygoprodeck_set_code' => 'The API result does not include a printing rarity.']);
        }
        $rarity = CardRarity::query()->firstOrCreate(['name' => $rarityName]);
        $language = Language::query()->findOrFail((int) $selection['language_id']);
        $edition = CardEdition::from((string) $selection['edition']);
        $printing = CardPrinting::query()->where('card_set_id', $set->id)
            ->where('card_number', $localParts['number'])->where('rarity_id', $rarity->id)
            ->where('language_id', $language->id)->where('edition', $edition)->lockForUpdate()->first();
        if ($printing !== null && $printing->card_id !== $card->id) {
            throw ValidationException::withMessages(['detail.ygoprodeck_set_code' => 'This printing identity is already linked to another card.']);
        }
        $printing ??= CardPrinting::query()->create([
            'card_id' => $card->id, 'card_set_id' => $set->id, 'set_code' => $selection['local_set_code'],
            'card_number' => $localParts['number'], 'rarity_id' => $rarity->id,
            'language_id' => $language->id, 'edition' => $edition,
        ]);

        return $printing;
    }

    public function complete(string $token): void
    {
        Cache::forget($this->cacheKey($token));
    }

    /** @return list<array<string, mixed>> */
    private function localListings(Card $card, ?User $user): array
    {
        return array_values($card->printings()->with(['set', 'rarity', 'language', 'singleDetail.condition', 'singleDetail.product'])
            ->get()->map(fn (CardPrinting $printing): array => [
                'set_code' => $printing->set_code,
                'set_name' => $printing->set?->name,
                'rarity' => $printing->rarity?->name,
                'language' => $printing->language?->name,
                'edition' => $printing->edition->value,
                'conditions' => ProductSingleDetail::query()->where('card_printing_id', $printing->id)
                    ->when($user !== null && ! $user->isAdmin(), fn ($query) => $query->whereHas('product', fn ($productQuery) => $productQuery->manageableBy($user)))
                    ->with('condition')
                    ->get()->map(fn (ProductSingleDetail $detail): string => $detail->condition->name)->values()->all(),
            ])->values()->all());
    }

    /** @return array{prefix: string, language: string, number: string} */
    private function parseSetCode(string $code): array
    {
        $code = strtoupper(trim($code));
        if (preg_match('/^([A-Z0-9]+)-(?:(EN|FR|DE|IT|PT|ES|JA|KO))?([A-Z0-9]+)$/', $code, $matches) !== 1) {
            throw ValidationException::withMessages(['detail.ygoprodeck_set_code' => 'Enter a valid set code.']);
        }

        return ['prefix' => $matches[1], 'language' => $matches[2] ?: 'EN', 'number' => $matches[3]];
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

    /** @return array{0: string, 1: string} */
    public function downloadCardImage(string $url, int $cardId, string $errorKey = 'detail.ygoprodeck_card_id'): array
    {
        return $this->artworks->downloadCardImage($url, $cardId, $errorKey);
    }

    /**
     * @param  array<string, mixed>  $card
     * @return array<string, mixed>
     */
    private function withAllArtworks(array $card): array
    {
        $name = trim((string) ($card['name'] ?? ''));
        if ($name === '' || ! isset($card['id'])) {
            return $card;
        }

        try {
            $full = $this->client->cardByName($name);
        } catch (\Throwable) {
            return $card;
        }

        if (! is_array($full) || (int) ($full['id'] ?? 0) !== (int) $card['id']) {
            return $card;
        }
        if (! is_array($full['card_images'] ?? null) || $full['card_images'] === []) {
            unset($full['card_images']);
        }

        return array_replace($card, $full);
    }

    /**
     * @param  list<array{key: string, provider_artwork_id: int|null, source_url: string, path: string, thumb_path: string}>  $artworks
     * @return list<array{key: string, provider_artwork_id: int|null, source_url: string, path: string, thumb_path: string, is_primary: bool}>
     */
    private function artworkPayload(array $artworks, ?string $selectedKey): array
    {
        return array_map(
            fn (array $artwork): array => $artwork + ['is_primary' => $artwork['key'] === $selectedKey],
            $artworks,
        );
    }

    private function cacheKey(string $token): string
    {
        return 'ygoprodeck:staged:'.hash('sha256', $token);
    }
}
