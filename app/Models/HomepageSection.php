<?php

namespace App\Models;

use App\Enums\HomepageSectionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** @property HomepageSectionType $type */
#[Fillable(['type', 'title', 'subtitle', 'config', 'sort_order', 'is_active'])]
class HomepageSection extends Model
{
    protected function casts(): array
    {
        return ['type' => HomepageSectionType::class, 'config' => 'array', 'is_active' => 'boolean'];
    }
}
