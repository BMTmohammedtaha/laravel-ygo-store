<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $excerpt
 * @property string $body
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property bool $is_published
 * @property CarbonInterface|null $published_at
 */
#[Fillable(['slug', 'title', 'excerpt', 'body', 'meta_title', 'meta_description', 'is_published', 'published_at'])]
class Page extends Model
{
    public const RESERVED_SLUGS = [
        'about',
        'faq',
        'shipping-policy',
        'return-policy',
        'privacy-policy',
        'terms',
    ];

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(fn (Builder $q): Builder => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function isReserved(): bool
    {
        return in_array($this->slug, self::RESERVED_SLUGS, true);
    }

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime'];
    }
}
