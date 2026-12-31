<?php

namespace App\Models;

use App\Enums\AddressType;
use Database\Factories\OrderAddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property AddressType $type
 * @property string $first_name
 * @property string $last_name
 * @property string|null $company
 * @property string|null $phone
 * @property string $line_1
 * @property string|null $line_2
 * @property string $city
 * @property string|null $state
 * @property string $postal_code
 * @property string $country
 */
#[Fillable([
    'order_id', 'type', 'first_name', 'last_name', 'company', 'phone', 'line_1', 'line_2',
    'city', 'state', 'postal_code', 'country',
])]
class OrderAddress extends Model
{
    /** @use HasFactory<OrderAddressFactory> */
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
            'type' => AddressType::class,
        ];
    }
}
