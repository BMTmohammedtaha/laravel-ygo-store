<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property int $product_id */
#[Fillable(['product_id', 'card_set_id', 'includes_full_set', 'notes'])]
class ProductSetDetail extends Model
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

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['includes_full_set' => 'boolean'];
    }
}
