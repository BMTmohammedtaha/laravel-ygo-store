<?php

namespace App\Models;

use App\Enums\CardEdition;
use Database\Factories\CardPrintingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

/**
 * @property int $id
 * @property int $card_id
 * @property int $card_set_id
 * @property string $set_code
 * @property string $card_number
 * @property int $rarity_id
 * @property int $language_id
 * @property CardEdition $edition
 * @property string|null $image_path
 * @property string|null $image_thumb_path
 */
#[Fillable([
    'card_id', 'card_set_id', 'set_code', 'card_number', 'rarity_id', 'language_id',
    'edition', 'image_path', 'image_thumb_path',
])]
class CardPrinting extends Model
{
    /** @use HasFactory<CardPrintingFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Card, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    /**
     * @return BelongsTo<CardSet, $this>
     */
    public function set(): BelongsTo
    {
        return $this->belongsTo(CardSet::class, 'card_set_id');
    }

    /**
     * @return BelongsTo<CardRarity, $this>
     */
    public function rarity(): BelongsTo
    {
        return $this->belongsTo(CardRarity::class, 'rarity_id');
    }

    /**
     * @return BelongsTo<Language, $this>
     */
    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    /**
     * @return HasOne<ProductSingleDetail, $this>
     */
    public function singleDetail(): HasOne
    {
        return $this->hasOne(ProductSingleDetail::class);
    }

    /**
     * @return HasMany<ProductSingleDetail, $this>
     */
    public function singleDetails(): HasMany
    {
        return $this->hasMany(ProductSingleDetail::class);
    }

    /** @return HasOneThrough<Product, ProductSingleDetail, $this> */
    public function product(): HasOneThrough
    {
        return $this->hasOneThrough(
            Product::class,
            ProductSingleDetail::class,
            'card_printing_id',
            'id',
            'id',
            'product_id',
        );
    }

    protected function casts(): array
    {
        return [
            'edition' => CardEdition::class,
        ];
    }
}
