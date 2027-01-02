<?php

namespace App\Models;

use App\Concerns\HasUlid;
use App\Concerns\HasUniqueSlug;
use App\Enums\CardAttribute;
use App\Enums\CardType;
use Database\Factories\CardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property string $search_name
 * @property string $slug
 * @property CardType $card_type
 * @property string|null $monster_type
 * @property CardAttribute|null $attribute
 * @property int|null $level
 * @property int|null $rank
 * @property int|null $link_rating
 * @property int|null $scale
 * @property list<string>|null $link_markers
 * @property int|null $atk
 * @property int|null $def
 * @property int|null $archetype_id
 * @property int|null $ygoprodeck_id
 * @property string|null $card_text
 * @property string|null $description
 * @property string|null $image_path
 * @property string|null $image_thumb_path
 * @property string|null $image_source_url
 * @property string $status
 * @property int $listings_count
 */
#[Fillable([
    'name', 'search_name', 'slug', 'card_type', 'monster_type', 'attribute', 'level',
    'rank', 'link_rating', 'scale', 'link_markers', 'atk', 'def', 'archetype_id', 'ygoprodeck_id', 'card_text', 'description',
    'image_path', 'image_thumb_path', 'image_source_url', 'status',
])]
class Card extends Model
{
    /** @use HasFactory<CardFactory> */
    use HasFactory, HasUlid, HasUniqueSlug;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PENDING_PURCHASE = 'pending_purchase';

    public const STATUS_ARCHIVED = 'archived';

    protected static function booting(): void
    {
        static::saving(function (Card $card): void {
            $card->search_name = Str::lower($card->name);
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        return static::generateUniqueSlug($name, $ignoreId);
    }

    /**
     * @param  Builder<Card>  $query
     * @return Builder<Card>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function isPendingPurchase(): bool
    {
        return $this->status === self::STATUS_PENDING_PURCHASE;
    }

    public function isVisiblePublicly(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * @return BelongsTo<Archetype, $this>
     */
    public function archetype(): BelongsTo
    {
        return $this->belongsTo(Archetype::class);
    }

    /**
     * @return HasMany<CardPrinting, $this>
     */
    public function printings(): HasMany
    {
        return $this->hasMany(CardPrinting::class);
    }

    /** @return HasMany<CardArtwork, $this> */
    public function artworks(): HasMany
    {
        return $this->hasMany(CardArtwork::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasOne<CardArtwork, $this> */
    public function primaryArtwork(): HasOne
    {
        return $this->hasOne(CardArtwork::class)->where('is_primary', true)->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsToMany<CardSet, $this> */
    public function sets(): BelongsToMany
    {
        return $this->belongsToMany(CardSet::class, 'card_printings', 'card_id', 'card_set_id');
    }

    public function displayName(): string
    {
        return $this->name;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'card_type' => CardType::class,
            'attribute' => CardAttribute::class,
            'level' => 'integer',
            'rank' => 'integer',
            'link_rating' => 'integer',
            'scale' => 'integer',
            'link_markers' => 'array',
            'atk' => 'integer',
            'def' => 'integer',
        ];
    }
}
