<?php

namespace App\Models;

use App\Concerns\HasUlid;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Carbon\CarbonInterface;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $ulid
 * @property int $order_id
 * @property PaymentMethod $method
 * @property string|null $gateway
 * @property string|null $gateway_reference
 * @property PaymentStatus $status
 * @property int $amount_cents
 * @property int $refunded_amount_cents
 * @property string $currency
 * @property CarbonInterface|null $paid_at
 * @property CarbonInterface|null $refunded_at
 * @property string|null $notes
 */
#[Fillable([
    'order_id', 'method', 'gateway', 'gateway_reference', 'status', 'amount_cents',
    'refunded_amount_cents', 'currency', 'paid_at', 'refunded_at', 'notes',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory, HasUlid;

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
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount_cents' => 'integer',
            'refunded_amount_cents' => 'integer',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }
}
