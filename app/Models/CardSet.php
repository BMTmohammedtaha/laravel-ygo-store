<?php

namespace App\Models;

use Database\Factories\CardSetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $code
 * @property string|null $release_date
 * @property string|null $description
 * @property string|null $image_path
 * @property string|null $image_thumb_path
 * @property int $total_cards
 * @property bool $is_active
 */
#[Fillable([
    'name', 'slug', 'code', 'release_date', 'description', 'image_path',
    'image_thumb_path', 'total_cards', 'is_active',
])]
class CardSet extends Model
{
    /** @use HasFactory<CardSetFactory> */
    use HasFactory;

    protected static function booting(): void
    {
        static::creating(function (CardSet $set): void {
            if (empty($set->slug)) {
                $set->slug = Str::slug($set->name);
            }
        });
    }

    /**
     * @return HasMany<CardPrinting, $this>
     */
    public function printings(): HasMany
    {
        return $this->hasMany(CardPrinting::class, 'card_set_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'total_cards' => 'integer',
        ];
    }
}
