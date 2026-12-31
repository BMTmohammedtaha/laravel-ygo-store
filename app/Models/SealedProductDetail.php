<?php

namespace App\Models;

use App\Enums\CardEdition;
use App\Enums\SealedType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $product_id
 * @property SealedType $sealed_type
 * @property CardEdition $edition
 * @property Carbon|null $release_date
 */
#[Fillable(['product_id', 'card_set_id', 'sealed_type', 'language_id', 'edition', 'release_date', 'manufacturer'])]
class SealedProductDetail extends Model
{
    protected $primaryKey = 'product_id';

    public $incrementing = false;

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** @return BelongsTo<CardSet, $this> */
    public function cardSet(): BelongsTo
    {
        return $this->belongsTo(CardSet::class, 'card_set_id');
    }

    /** @return BelongsTo<Language, $this> */
    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'sealed_type' => SealedType::class,
            'edition' => CardEdition::class,
            'release_date' => 'date',
        ];
    }
}
