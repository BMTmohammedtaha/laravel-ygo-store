<?php

namespace App\Services\Cards;

use App\Data\CardImportRow;
use App\Enums\CardAttribute;
use App\Enums\CardEdition;
use App\Enums\CardType;
use App\Models\Archetype;
use App\Models\Card;
use App\Models\CardPrinting;
use App\Models\CardRarity;
use App\Models\CardSet;
use App\Models\Import;
use App\Models\Language;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class CardImportService
{
    /** @param iterable<CardImportRow> $rows */
    public function import(iterable $rows, ?Import $import = null): void
    {
        $processed = 0;
        $imported = 0;
        $errors = [];
        foreach ($rows as $row) {
            $processed++;
            try {
                if (isset($row->data['__error'])) {
                    throw new InvalidArgumentException((string) $row->data['__error']);
                }
                DB::transaction(fn () => $this->upsert($row->data));
                $imported++;
            } catch (Throwable $exception) {
                $errors[] = ['row' => $row->rowNumber, 'message' => mb_substr($exception->getMessage(), 0, 300)];
            }
        }
        $import?->update(['status' => 'completed', 'total_rows' => $processed, 'processed_rows' => $processed, 'imported_rows' => $imported, 'failed_rows' => $processed - $imported, 'errors' => array_slice($errors, 0, 200), 'completed_at' => now()]);
    }

    /** @param array<string, mixed> $row */
    private function upsert(array $row): void
    {
        $cardName = trim((string) ($row['card_name'] ?? ''));
        $setCode = strtoupper(trim((string) ($row['set_code'] ?? '')));
        $setName = trim((string) ($row['set_name'] ?? ''));
        $type = CardType::tryFrom((string) ($row['card_type'] ?? ''));
        if ($cardName === '' || $setCode === '' || $setName === '' || $type === null) {
            throw new InvalidArgumentException('Card name, set name/code and valid card_type are required.');
        }
        $edition = CardEdition::tryFrom((string) ($row['edition'] ?? 'unlimited'));
        if ($edition === null) {
            throw new InvalidArgumentException('Edition is invalid.');
        }
        $attribute = ($row['attribute'] ?? '') === '' ? null : CardAttribute::tryFrom((string) $row['attribute']);
        if (($row['attribute'] ?? '') !== '' && $attribute === null) {
            throw new InvalidArgumentException('Card attribute is invalid.');
        }

        $set = CardSet::query()->firstOrCreate(['code' => $setCode], ['name' => $setName, 'release_date' => $row['set_release_date'] ?? null, 'is_active' => true]);
        $archetypeName = trim((string) ($row['archetype'] ?? ''));
        $archetype = $archetypeName === '' ? null : Archetype::query()->firstOrCreate(['name' => $archetypeName]);
        $card = Card::query()->firstOrNew(['name' => $cardName, 'card_type' => $type]);
        $card->fill([
            'monster_type' => $row['monster_type'] ?? null, 'attribute' => $attribute,
            'level' => $this->nullableInt($row['level'] ?? null), 'rank' => $this->nullableInt($row['rank'] ?? null),
            'link_rating' => $this->nullableInt($row['link_rating'] ?? null), 'atk' => $this->nullableInt($row['atk'] ?? null),
            'def' => $this->nullableInt($row['def'] ?? null), 'archetype_id' => $archetype?->id,
            'card_text' => $row['card_text'] ?? null, 'image_source_url' => $row['image_url'] ?? null,
        ])->save();

        $rarityName = trim((string) ($row['rarity'] ?? 'Common'));
        $rarity = CardRarity::query()->firstOrCreate(['name' => $rarityName]);
        $languageCode = strtolower(trim((string) ($row['language'] ?? 'en')));
        $language = Language::query()->firstOrCreate(['code' => $languageCode], ['name' => strtoupper($languageCode), 'is_active' => true]);
        CardPrinting::query()->firstOrCreate([
            'card_set_id' => $set->id, 'card_number' => (string) ($row['card_number'] ?? ''),
            'rarity_id' => $rarity->id, 'language_id' => $language->id, 'edition' => $edition,
        ], ['card_id' => $card->id, 'set_code' => (string) ($row['set_code_printing'] ?? $setCode)]);
    }

    private function nullableInt(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
