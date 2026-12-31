<?php

namespace App\Models;

use App\Concerns\HasUlid;
use App\Services\Content\StoreSettingService;
use Database\Factories\CartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $ulid
 * @property int|null $user_id
 * @property string|null $token
 * @property string $currency
 * @property-read Collection<int, CartItem> $items
 */
#[Fillable(['user_id', 'token', 'currency'])]
class Cart extends Model
{
    /** @use HasFactory<CartFactory> */
    use HasFactory, HasUlid;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public static function forUser(User $user): self
    {
        $code = app(StoreSettingService::class)->get('currency.code', 'USD');
        $currency = is_string($code) && strlen(trim($code)) === 3 ? strtoupper(trim($code)) : 'USD';

        return static::query()->firstOrCreate(['user_id' => $user->id], ['currency' => $currency]);
    }
}
