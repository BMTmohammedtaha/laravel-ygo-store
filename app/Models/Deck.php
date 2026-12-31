<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property int $product_id */
#[Fillable(['product_id', 'description', 'format'])]
class Deck extends Model
{
    protected $primaryKey = 'product_id';

    public $incrementing = false;

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** @return HasMany<DeckCard, $this> */
    public function deckCards(): HasMany
    {
        return $this->hasMany(DeckCard::class, 'deck_id', 'product_id')->orderBy('zone')->orderBy('sort_order');
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [];
    }
}
