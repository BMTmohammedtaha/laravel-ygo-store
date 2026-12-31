<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property int $product_id */
#[Fillable(['product_id', 'card_count', 'composition_description', 'condition_id', 'language_id'])]
class LotDetail extends Model
{
    protected $primaryKey = 'product_id';

    public $incrementing = false;

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** @return BelongsTo<CardCondition, $this> */
    public function condition(): BelongsTo
    {
        return $this->belongsTo(CardCondition::class);
    }

    /** @return BelongsTo<Language, $this> */
    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['card_count' => 'integer'];
    }
}
