<?php

namespace App\Services\Shipping;

use App\Models\Baladiya;
use App\Models\Cart;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\Content\StoreSettingService;
use App\Support\Money;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ZRExpressShippingQuotes
{
    public function __construct(private readonly ZRExpressClient $client, private readonly StoreSettingService $settings) {}

    /** @return array{amount_cents: int, currency: string, delivery_type: string} */
    public function create(User $user, Cart $cart, ShippingMethod $method, Baladiya $baladiya, string $deliveryType = 'home'): array
    {
        session()->forget('zr_express.shipping_quote');

        if ($cart->currency !== 'DZD') {
            throw ValidationException::withMessages([
                'shipping_method_id' => 'ZR Express quotes are available in DZD only. Refresh your cart to use the store currency.',
            ]);
        }

        $rate = $this->calculate($baladiya, $deliveryType);
        $quote = [
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'cart_id' => $cart->id,
            'shipping_method_id' => $method->id,
            'baladiya_id' => $baladiya->id,
            'origin_wilaya_id' => $this->originWilayaId(),
            'amount_cents' => $rate['amount_cents'],
            'currency' => 'DZD',
            'delivery_type' => $rate['delivery_type'],
            'expires_at' => now()->addMinutes(5)->timestamp,
        ];
        session()->put('zr_express.shipping_quote', $quote);

        return $rate;
    }

    /** @return array{amount_cents: int, currency: string, delivery_type: string} */
    public function calculate(Baladiya $baladiya, string $deliveryType = 'home'): array
    {
        $territoryIds = $this->territoryCandidates($baladiya);
        if ($territoryIds === []) {
            throw ValidationException::withMessages([
                'shipping.baladiya_id' => 'ZR Express does not have a mapped destination for this commune yet.',
            ]);
        }

        $requestedDeliveryType = $deliveryType === 'pickup-point' ? 'pickup-point' : 'home';
        $homePrice = null;
        $receivedRate = false;

        foreach ($territoryIds as $territoryId) {
            $rate = $this->client->rateOrNull($territoryId);
            if ($rate === null || ! is_array($rate['deliveryPrices'] ?? null)) {
                continue;
            }

            $receivedRate = true;

            foreach ($rate['deliveryPrices'] as $price) {
                if (! is_array($price) || strtolower((string) ($price['deliveryType'] ?? '')) !== $requestedDeliveryType) {
                    continue;
                }

                $value = $price['price'] ?? null;
                if (is_numeric($value) && (float) $value >= 0) {
                    $homePrice = (float) $value;
                    break 2;
                }
            }
        }

        if ($homePrice === null) {
            throw ValidationException::withMessages([
                'shipping_method_id' => $receivedRate
                    ? 'ZR Express has no valid '.$requestedDeliveryType.' rate for this destination.'
                    : 'ZR Express does not offer a rate for this destination.',
            ]);
        }

        $amount = Money::parseToCents($homePrice);

        return [
            'amount_cents' => $amount,
            'currency' => 'DZD',
            'delivery_type' => $requestedDeliveryType,
        ];
    }

    public function activeForOrder(User $user, Cart $cart, ShippingMethod $method, int $baladiyaId, string $deliveryType = 'home'): int
    {
        $quote = $this->validSessionQuote($user, $cart, $method);

        if ($quote === null || (int) ($quote['baladiya_id'] ?? 0) !== $baladiyaId || ($quote['delivery_type'] ?? 'home') !== $deliveryType) {
            throw ValidationException::withMessages([
                'shipping_method_id' => 'Your ZR Express quote expired or no longer matches this destination. Calculate shipping again.',
            ]);
        }

        return $quote['amount_cents'];
    }

    /** @return array{id: string, baladiya_id: int, amount_cents: int, expires_at: int, delivery_type: string}|null */
    public function activeForCheckout(User $user, Cart $cart, ShippingMethod $method, ?int $baladiyaId): ?array
    {
        $quote = $this->validSessionQuote($user, $cart, $method);

        if ($quote === null || $baladiyaId === null || (int) ($quote['baladiya_id'] ?? 0) !== $baladiyaId) {
            return null;
        }

        return [
            'id' => $quote['id'],
            'baladiya_id' => (int) $quote['baladiya_id'],
            'amount_cents' => $quote['amount_cents'],
            'expires_at' => (int) $quote['expires_at'],
            'delivery_type' => (string) ($quote['delivery_type'] ?? 'home'),
        ];
    }

    /** @return list<string> */
    private function territoryCandidates(Baladiya $baladiya): array
    {
        $baladiya->loadMissing('wilaya');

        return array_values(array_unique(array_filter([
            $baladiya->zr_territory_id,
            $baladiya->zr_parent_territory_id,
            $baladiya->wilaya?->zr_territory_id,
        ], fn (?string $id): bool => $id !== null && $id !== '')));
    }

    /** @return array<string, mixed>|null */
    private function validSessionQuote(User $user, Cart $cart, ShippingMethod $method): ?array
    {
        $quote = session()->get('zr_express.shipping_quote');

        if (is_array($quote) && (int) ($quote['origin_wilaya_id'] ?? 0) !== $this->originWilayaId()) {
            session()->forget('zr_express.shipping_quote');

            return null;
        }

        if (! is_array($quote)
            || (int) ($quote['user_id'] ?? 0) !== (int) $user->id
            || (int) ($quote['cart_id'] ?? 0) !== (int) $cart->id
            || (int) ($quote['shipping_method_id'] ?? 0) !== (int) $method->id
            || (int) ($quote['expires_at'] ?? 0) < now()->timestamp
            || ($quote['currency'] ?? null) !== 'DZD'
            || (int) ($quote['origin_wilaya_id'] ?? 0) !== $this->originWilayaId()
            || ! is_int($quote['amount_cents'] ?? null)
            || ! is_string($quote['id'] ?? null)
            || $quote['id'] === '') {
            return null;
        }

        return $quote;
    }

    private function originWilayaId(): int
    {
        return (int) ($this->settings->get('shipping.store_wilaya_id') ?? 0);
    }
}
