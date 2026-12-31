<?php

namespace App\Models;

use App\Concerns\HasUniqueSlug;
use Database\Factories\CardConditionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $abbreviation
 * @property int $sort_order
 */
#[Fillable(['name', 'slug', 'abbreviation', 'sort_order'])]
class CardCondition extends Model
{
    /** @use HasFactory<CardConditionFactory> */
    use HasFactory, HasUniqueSlug;

    /**
     * @return HasMany<ProductSingleDetail, $this>
     */
    public function singleDetails(): HasMany
    {
        return $this->hasMany(ProductSingleDetail::class, 'condition_id');
    }
}
