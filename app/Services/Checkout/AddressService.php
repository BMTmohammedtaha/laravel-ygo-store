<?php

namespace App\Services\Checkout;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddressService
{
    public const FIELDS = [
        'first_name', 'last_name', 'company', 'phone', 'line_1', 'line_2',
        'city', 'state', 'postal_code', 'country',
    ];

    /**
     * @param  array<string, mixed>  $data
     * @return array{shipping: array<string, mixed>, billing: array<string, mixed>|null}
     */
    public function resolveCheckoutAddresses(User $user, array $data): array
    {
        $shipping = $this->resolveShipping($user, $data);
        $billingSame = (bool) ($data['billing_same_as_shipping'] ?? true);
        $billing = $billingSame ? null : $this->resolveBilling($user, $data);

        return ['shipping' => $shipping, 'billing' => $billing];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolveShipping(User $user, array $data): array
    {
        $addressId = $data['shipping_address_id'] ?? null;

        if ($addressId !== null) {
            $address = $this->ownedAddress($user, (int) $addressId, 'shipping_address_id');

            return $this->snapshot($address);
        }

        $input = is_array($data['shipping'] ?? null) ? $data['shipping'] : [];
        $normalized = $this->normalize($input);

        if ((bool) ($input['save_address'] ?? $data['save_address'] ?? false)) {
            $address = $this->saveFromCheckout($user, $input, shipping: true);

            return $this->snapshot($address);
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolveBilling(User $user, array $data): array
    {
        $addressId = $data['billing_address_id'] ?? null;

        if ($addressId !== null) {
            $address = $this->ownedAddress($user, (int) $addressId, 'billing_address_id');

            return $this->snapshot($address);
        }

        $input = is_array($data['billing'] ?? null) ? $data['billing'] : [];

        return $this->normalize($input);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function saveFromCheckout(User $user, array $input, bool $shipping = true): Address
    {
        return DB::transaction(function () use ($user, $input, $shipping): Address {
            $normalized = $this->normalize($input);
            $isFirst = ! Address::query()->where('user_id', $user->id)->exists();

            $address = Address::query()->create([
                'user_id' => $user->id,
                'label' => isset($input['label']) && is_string($input['label']) ? $input['label'] : null,
                ...$normalized,
                'is_default_shipping' => $shipping && $isFirst,
                'is_default_billing' => $shipping && $isFirst,
            ]);

            return $address;
        });
    }

    /**
     * @param  Address|array<string, mixed>  $address
     * @return array<string, mixed>
     */
    public function snapshot(Address|array $address): array
    {
        $values = $address instanceof Address ? $address->getAttributes() : $address;
        $snapshot = [];

        foreach (self::FIELDS as $field) {
            $snapshot[$field] = $values[$field] ?? null;
        }

        $snapshot['country'] = strtoupper((string) ($snapshot['country'] ?? 'US'));

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function normalize(array $input): array
    {
        return [
            'first_name' => trim((string) ($input['first_name'] ?? '')),
            'last_name' => trim((string) ($input['last_name'] ?? '')),
            'company' => $this->nullableString($input['company'] ?? null),
            'phone' => $this->nullableString($input['phone'] ?? null),
            'line_1' => trim((string) ($input['line_1'] ?? '')),
            'line_2' => $this->nullableString($input['line_2'] ?? null),
            'city' => trim((string) ($input['city'] ?? '')),
            'state' => $this->nullableString($input['state'] ?? null),
            'postal_code' => trim((string) ($input['postal_code'] ?? '')),
            'country' => strtoupper(trim((string) ($input['country'] ?? 'US'))),
        ];
    }

    private function ownedAddress(User $user, int $addressId, string $field): Address
    {
        $address = Address::query()
            ->whereKey($addressId)
            ->where('user_id', $user->id)
            ->first();

        if ($address === null) {
            throw ValidationException::withMessages([
                $field => 'The selected address is not available.',
            ]);
        }

        return $address;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }
}
