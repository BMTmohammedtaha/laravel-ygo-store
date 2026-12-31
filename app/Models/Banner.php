<?php

namespace App\Models;

use App\Enums\BannerPlacement;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'subtitle', 'image_path', 'link_url', 'link_label', 'placement', 'sort_order', 'is_active', 'starts_at', 'ends_at'])]
class Banner extends Model
{
    protected function casts(): array
    {
        return ['placement' => BannerPlacement::class, 'is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }
}
