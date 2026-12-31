<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Carbon\CarbonInterface;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property string|null $carrier
 * @property string|null $service
 * @property string|null $tracking_number
 * @property string|null $tracking_url
 * @property ShipmentStatus $status
 * @property CarbonInterface|null $shipped_at
 * @property CarbonInterface|null $delivered_at
 * @property string|null $notes
 */
#[Fillable([
    'order_id', 'carrier', 'service', 'tracking_number', 'tracking_url', 'status',
    'shipped_at', 'delivered_at', 'notes',
])]
class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }
}
