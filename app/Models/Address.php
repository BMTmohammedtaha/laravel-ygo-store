<?php

namespace App\Models;

use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $label
 * @property bool $is_default_shipping
 * @property bool $is_default_billing
 * @property string $first_name
 * @property string $last_name
 * @property string|null $company
 * @property string|null $phone
 * @property string $line_1
 * @property string|null $line_2
 * @property int|null $baladiya_id
 * @property string $city
 * @property string|null $state
 * @property string $postal_code
 * @property string $country
 */
#[Fillable([
    'user_id', 'label', 'first_name', 'last_name', 'company', 'phone', 'line_1', 'line_2', 'baladiya_id',
    'city', 'state', 'postal_code', 'country', 'is_default_shipping', 'is_default_billing',
])]
class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Baladiya, $this>
     */
    public function baladiya(): BelongsTo
    {
        return $this->belongsTo(Baladiya::class);
    }

    protected function casts(): array
    {
        return [
            'is_default_shipping' => 'boolean',
            'is_default_billing' => 'boolean',
        ];
    }
}
