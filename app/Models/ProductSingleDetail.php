<?php

namespace App\Models;

use Database\Factories\ProductSingleDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $product_id
 * @property int $card_printing_id
 * @property int $condition_id
 * @property-read Product $product
 * @property-read CardPrinting $cardPrinting
 * @property-read CardCondition $condition
 */
#[Fillable(['product_id', 'card_printing_id', 'condition_id'])]
class ProductSingleDetail extends Model
{
    /** @use HasFactory<ProductSingleDetailFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<CardPrinting, $this>
     */
    public function cardPrinting(): BelongsTo
    {
        return $this->belongsTo(CardPrinting::class);
    }

    /**
     * @return BelongsTo<CardCondition, $this>
     */
    public function condition(): BelongsTo
    {
        return $this->belongsTo(CardCondition::class, 'condition_id');
    }
}
