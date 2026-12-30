<?php

namespace App\Models;

use Database\Factories\CardRarityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $abbreviation
 * @property int $sort_order
 */
#[Fillable(['name', 'slug', 'abbreviation', 'sort_order'])]
class CardRarity extends Model
{
    /** @use HasFactory<CardRarityFactory> */
    use HasFactory;

    protected static function booting(): void
    {
        static::creating(function (CardRarity $rarity): void {
            if (empty($rarity->slug)) {
                $rarity->slug = Str::slug($rarity->name);
            }
        });
    }

    /**
     * @return HasMany<CardPrinting, $this>
     */
    public function printings(): HasMany
    {
        return $this->hasMany(CardPrinting::class, 'rarity_id');
    }
}
