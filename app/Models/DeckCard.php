<?php

namespace App\Models;

use App\Enums\DeckZone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $deck_id
 * @property int $card_id
 * @property int|null $card_printing_id
 * @property DeckZone $zone
 * @property int $quantity
 */
#[Fillable(['deck_id', 'card_id', 'card_printing_id', 'zone', 'quantity', 'sort_order'])]
class DeckCard extends Model
{
    /** @return BelongsTo<Deck, $this> */
    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class, 'deck_id', 'product_id');
    }

    /** @return BelongsTo<Card, $this> */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    /** @return BelongsTo<CardPrinting, $this> */
    public function cardPrinting(): BelongsTo
    {
        return $this->belongsTo(CardPrinting::class);
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'zone' => DeckZone::class,
            'quantity' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
