<?php

namespace App\Models;

use App\Enums\ProductType;
use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $product_id
 * @property int|null $card_id
 * @property string $product_name
 * @property string|null $product_slug
 * @property string $sku
 * @property ProductType $product_type
 * @property int $unit_price_cents
 * @property int $quantity
 * @property int $line_total_cents
 * @property array<string, mixed>|null $product_snapshot
 * @property string|null $owner_name_snapshot
 * @property string|null $owner_email_snapshot
 * @property int|null $owner_user_id_snapshot
 * @property-read Order $order
 * @property-read Product|null $product
 * @property-read Card|null $card
 */
#[Fillable([
    'order_id', 'product_id', 'card_id', 'product_name', 'product_slug', 'sku',
    'product_type', 'unit_price_cents', 'quantity', 'line_total_cents', 'product_snapshot',
    'owner_name_snapshot', 'owner_email_snapshot', 'owner_user_id_snapshot',
])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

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
            'product_type' => ProductType::class,
            'unit_price_cents' => 'integer',
            'quantity' => 'integer',
            'line_total_cents' => 'integer',
            'owner_user_id_snapshot' => 'integer',
            'product_snapshot' => 'array',
        ];
    }
}
