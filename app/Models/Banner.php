<?php

namespace App\Models;

use App\Enums\BannerPlacement;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string|null $title
 * @property string|null $subtitle
 * @property string $image_path
 * @property string|null $link_url
 * @property string|null $link_label
 * @property BannerPlacement $placement
 * @property int $sort_order
 * @property bool $is_active
 * @property CarbonInterface|null $starts_at
 * @property CarbonInterface|null $ends_at
 */
#[Fillable(['title', 'subtitle', 'image_path', 'link_url', 'link_label', 'placement', 'sort_order', 'is_active', 'starts_at', 'ends_at'])]
class Banner extends Model
{
    protected function casts(): array
    {
        return ['placement' => BannerPlacement::class, 'is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }
}
