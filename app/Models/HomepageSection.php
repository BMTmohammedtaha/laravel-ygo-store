<?php

namespace App\Models;

use App\Enums\HomepageSectionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property HomepageSectionType $type
 * @property string|null $title
 * @property string|null $subtitle
 * @property array<string, mixed>|null $config
 * @property int $sort_order
 * @property bool $is_active
 */
#[Fillable(['type', 'title', 'subtitle', 'config', 'sort_order', 'is_active'])]
class HomepageSection extends Model
{
    protected function casts(): array
    {
        return ['type' => HomepageSectionType::class, 'config' => 'array', 'is_active' => 'boolean'];
    }
}
