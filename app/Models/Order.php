<?php

namespace App\Models;

use App\Concerns\HasUlid;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Carbon\CarbonInterface;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $ulid
 * @property string $order_number
 * @property int|null $user_id
 * @property string $email
 * @property string|null $phone
 * @property OrderStatus $status
 * @property PaymentStatus $payment_status
 * @property string $currency
 * @property int $subtotal_cents
 * @property int $discount_total_cents
 * @property int $shipping_total_cents
 * @property int $tax_total_cents
 * @property int $grand_total_cents
 * @property string|null $delivery_type
 * @property array<string, mixed>|null $zr_stopdesk_snapshot
 * @property int|null $coupon_id
 * @property int|null $shipping_method_id
 * @property string|null $coupon_code
 * @property string|null $shipping_method_name
 * @property string|null $customer_note
 * @property string|null $admin_note
 * @property CarbonInterface|null $placed_at
 * @property CarbonInterface|null $confirmed_at
 * @property CarbonInterface|null $processing_at
 * @property CarbonInterface|null $packed_at
 * @property CarbonInterface|null $shipped_at
 * @property CarbonInterface|null $delivered_at
 * @property CarbonInterface|null $refunded_at
 * @property CarbonInterface|null $cancelled_at
 * @property CarbonInterface|null $restocked_at
 * @property-read Collection<int, OrderItem> $items
 * @property-read Collection<int, OrderAddress> $addresses
 * @property-read Collection<int, Payment> $payments
 * @property-read Collection<int, Shipment> $shipments
 * @property-read Coupon|null $coupon
 * @property-read ShippingMethod|null $shippingMethod
 * @property-read User|null $user
 */
#[Fillable([
    'user_id', 'email', 'phone', 'status', 'payment_status', 'currency', 'subtotal_cents',
    'discount_total_cents', 'shipping_total_cents', 'tax_total_cents', 'grand_total_cents',
    'coupon_id', 'coupon_code', 'shipping_method_id', 'shipping_method_name', 'customer_note', 'admin_note', 'placed_at',
    'confirmed_at', 'processing_at', 'packed_at', 'shipped_at', 'delivered_at',
    'cancelled_at', 'refunded_at', 'restocked_at',
    'delivery_type', 'zr_stopdesk_snapshot',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, HasUlid;

    protected static function booting(): void
    {
        static::creating(function (Order $order): void {
            if (empty($order->order_number)) {
                $order->order_number = static::generateOrderNumber();
            }
        });
    }

    public static function generateOrderNumber(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $suffix = '';

        for ($i = 0; $i < 6; $i++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return 'YGO-'.now()->format('ymd').'-'.$suffix;
    }

    public function isPending(): bool
    {
        return $this->status === OrderStatus::Pending;
    }

    /**
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Pending);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<OrderAddress, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(OrderAddress::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<Shipment, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * @return BelongsTo<ShippingMethod, $this>
     */
    public function shippingMethod(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class);
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'zr_stopdesk_snapshot' => 'array',
            'payment_status' => PaymentStatus::class,
            'subtotal_cents' => 'integer',
            'discount_total_cents' => 'integer',
            'shipping_total_cents' => 'integer',
            'tax_total_cents' => 'integer',
            'grand_total_cents' => 'integer',
            'placed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'processing_at' => 'datetime',
            'packed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'refunded_at' => 'datetime',
            'restocked_at' => 'datetime',
        ];
    }
}
