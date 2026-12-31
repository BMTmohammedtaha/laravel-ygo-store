<?php

namespace App\Models;

use App\Enums\AccessoryType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $product_id
 * @property AccessoryType $accessory_type
 */
#[Fillable(['product_id', 'accessory_type', 'brand', 'model', 'color', 'dimensions'])]
class AccessoryDetail extends Model
{
    protected $primaryKey = 'product_id';

    public $incrementing = false;

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['accessory_type' => AccessoryType::class];
    }
}
