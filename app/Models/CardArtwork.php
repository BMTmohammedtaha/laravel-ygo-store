<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $card_id
 * @property int|null $provider_artwork_id
 * @property string|null $source_url
 * @property string $path
 * @property string|null $thumb_path
 * @property bool $is_primary
 * @property int $sort_order
 * @property-read Card $card
 */
#[Fillable([
    'card_id', 'provider_artwork_id', 'source_url', 'path', 'thumb_path', 'is_primary', 'sort_order',
])]
class CardArtwork extends Model
{
    /**
     * @return BelongsTo<Card, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    protected function casts(): array
    {
        return [
            'provider_artwork_id' => 'integer',
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
