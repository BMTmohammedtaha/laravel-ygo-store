<?php

namespace App\Services\Shipping;

use App\Models\Baladiya;
use App\Models\Cart;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ZRExpressShippingQuotes
{
    public function __construct(private readonly ZRExpressClient $client) {}

    /** @return array{amount_cents: int, currency: string, delivery_type: string} */
    public function create(User $user, Cart $cart, ShippingMethod $method, Baladiya $baladiya): array
    {
        if ($cart->currency !== 'DZD') {
            throw ValidationException::withMessages([
                'shipping_method_id' => 'ZR Express quotes are available in DZD only. Refresh your cart to use the store currency.',
            ]);
        }
        if (! $baladiya->zr_territory_id) {
            throw ValidationException::withMessages([
                'shipping.baladiya_id' => 'ZR Express does not have a mapped destination for this commune yet.',
            ]);
        }

        $rate = $this->client->rate($baladiya->zr_territory_id);
        $home = collect($rate['deliveryPrices'])->first(fn (array $price): bool =>
            strtolower((string) ($price['deliveryType'] ?? '')) === 'home'
        );

        if (! is_array($home) || ! is_numeric($home['price'] ?? null) || (float) $home['price'] < 0) {
            throw ValidationException::withMessages([
                'shipping_method_id' => 'ZR Express has no valid home-delivery rate for this destination.',
            ]);
        }

        $amount = Money::parseToCents((float) $home['price']);
        $quote = [
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'cart_id' => $cart->id,
            'shipping_method_id' => $method->id,
            'baladiya_id' => $baladiya->id,
            'amount_cents' => $amount,
            'currency' => 'DZD',
            'delivery_type' => 'home',
            'expires_at' => now()->addMinutes(5)->timestamp,
        ];
        session()->put('zr_express.shipping_quote', $quote);

        return [
            'amount_cents' => $amount,
            'currency' => 'DZD',
            'delivery_type' => 'home',
        ];
    }

    public function activeForOrder(User $user, Cart $cart, ShippingMethod $method, int $baladiyaId): int
    {
        $quote = session()->get('zr_express.shipping_quote');
        if (! is_array($quote)
            || (int) ($quote['user_id'] ?? 0) !== $user->id
            || (int) ($quote['cart_id'] ?? 0) !== $cart->id
            || (int) ($quote['shipping_method_id'] ?? 0) !== $method->id
            || (int) ($quote['baladiya_id'] ?? 0) !== $baladiyaId
            || (int) ($quote['expires_at'] ?? 0) < now()->timestamp
            || ($quote['currency'] ?? null) !== 'DZD'
            || ! is_int($quote['amount_cents'] ?? null)) {
            throw ValidationException::withMessages([
                'shipping_method_id' => 'Your ZR Express quote expired or no longer matches this destination. Calculate shipping again.',
            ]);
        }

        return $quote['amount_cents'];
    }

    public function activeForCheckout(User $user, Cart $cart, ShippingMethod $method): ?int
    {
        $quote = session()->get('zr_express.shipping_quote');

        return is_array($quote)
            && (int) ($quote['user_id'] ?? 0) === $user->id
            && (int) ($quote['cart_id'] ?? 0) === $cart->id
            && (int) ($quote['shipping_method_id'] ?? 0) === $method->id
            && (int) ($quote['expires_at'] ?? 0) >= now()->timestamp
            && ($quote['currency'] ?? null) === 'DZD'
            && is_int($quote['amount_cents'] ?? null)
                ? $quote['amount_cents']
                : null;
    }
}
