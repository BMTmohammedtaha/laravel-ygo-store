<?php

namespace App\Models;

use Database\Factories\ArchetypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 */
#[Fillable(['name', 'slug', 'description'])]
class Archetype extends Model
{
    /** @use HasFactory<ArchetypeFactory> */
    use HasFactory;

    protected static function booting(): void
    {
        static::creating(function (Archetype $archetype): void {
            if (empty($archetype->slug)) {
                $archetype->slug = Str::slug($archetype->name);
            }
        });
    }

    /**
     * @return HasMany<Card, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }
}
