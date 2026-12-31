<?php

namespace App\Services\Checkout;

use App\Models\Address;
use App\Models\Baladiya;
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

        return $this->snapshot($normalized);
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

        return $this->snapshot($this->normalize($input));
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function saveFromCheckout(User $user, array $input, bool $shipping = true): Address
    {
        return $this->createForUser($user, [
            ...$input,
            'is_default_shipping' => false,
            'is_default_billing' => false,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForUser(User $user, array $data): Address
    {
        return DB::transaction(function () use ($user, $data): Address {
            Address::query()->where('user_id', $user->id)->lockForUpdate()->get();

            $isFirst = ! Address::query()->where('user_id', $user->id)->exists();
            $defaultShipping = $isFirst || (bool) ($data['is_default_shipping'] ?? false);
            $defaultBilling = $isFirst || (bool) ($data['is_default_billing'] ?? false);

            if ($defaultShipping && ! $isFirst) {
                Address::query()
                    ->where('user_id', $user->id)
                    ->where('is_default_shipping', true)
                    ->update(['is_default_shipping' => false]);
            }

            if ($defaultBilling && ! $isFirst) {
                Address::query()
                    ->where('user_id', $user->id)
                    ->where('is_default_billing', true)
                    ->update(['is_default_billing' => false]);
            }

            return Address::query()->create([
                'user_id' => $user->id,
                'label' => $this->label($data['label'] ?? null),
                ...$this->normalize($data),
                'is_default_shipping' => $defaultShipping,
                'is_default_billing' => $defaultBilling,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateForUser(Address $address, array $data): Address
    {
        return DB::transaction(function () use ($address, $data): Address {
            Address::query()
                ->where('user_id', $address->user_id)
                ->lockForUpdate()
                ->get();

            $defaultShipping = (bool) ($data['is_default_shipping'] ?? false);
            $defaultBilling = (bool) ($data['is_default_billing'] ?? false);

            if ($defaultShipping) {
                Address::query()
                    ->where('user_id', $address->user_id)
                    ->whereKeyNot($address->id)
                    ->where('is_default_shipping', true)
                    ->update(['is_default_shipping' => false]);
            }

            if ($defaultBilling) {
                Address::query()
                    ->where('user_id', $address->user_id)
                    ->whereKeyNot($address->id)
                    ->where('is_default_billing', true)
                    ->update(['is_default_billing' => false]);
            }

            $address->fill([
                'label' => $this->label($data['label'] ?? null),
                ...$this->normalize($data),
                'is_default_shipping' => $defaultShipping,
                'is_default_billing' => $defaultBilling,
            ]);
            $address->save();

            return $address->refresh();
        });
    }

    public function deleteAddress(Address $address): void
    {
        DB::transaction(function () use ($address): void {
            $address->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function present(Address $address): array
    {
        $address->loadMissing('baladiya.wilaya');
        $fullName = trim($address->first_name.' '.$address->last_name);
        $locality = $address->city
            .($address->state ? ', '.$address->state : '')
            .' '.$address->postal_code;
        $lines = array_values(array_filter([
            $fullName,
            $address->company,
            $address->line_1,
            $address->line_2,
            $locality,
            $address->country,
        ], fn (?string $line): bool => filled($line)));

        return [
            'id' => $address->id,
            'label' => $address->label,
            'first_name' => $address->first_name,
            'last_name' => $address->last_name,
            'full_name' => $fullName,
            'company' => $address->company,
            'phone' => $address->phone,
            'line_1' => $address->line_1,
            'line_2' => $address->line_2,
            'baladiya_id' => $address->baladiya_id,
            'wilaya_code' => $address->baladiya?->wilaya?->code,
            'city' => $address->city,
            'state' => $address->state,
            'postal_code' => $address->postal_code,
            'country' => $address->country,
            'is_default_shipping' => $address->is_default_shipping,
            'is_default_billing' => $address->is_default_billing,
            'formatted_lines' => $lines,
        ];
    }

    private function label(mixed $label): ?string
    {
        if (! is_string($label)) {
            return null;
        }

        $label = trim($label);

        return $label === '' ? null : $label;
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
        $baladiya = filled($input['baladiya_id'] ?? null)
            ? Baladiya::query()->with('wilaya')->find((int) $input['baladiya_id'])
            : null;

        return [
            'first_name' => trim((string) ($input['first_name'] ?? '')),
            'last_name' => trim((string) ($input['last_name'] ?? '')),
            'company' => $this->nullableString($input['company'] ?? null),
            'phone' => $this->nullableString($input['phone'] ?? null),
            'line_1' => trim((string) ($input['line_1'] ?? '')),
            'line_2' => $this->nullableString($input['line_2'] ?? null),
            'city' => $baladiya?->name_fr ?? trim((string) ($input['city'] ?? '')),
            'state' => $baladiya?->wilaya?->name_fr ?? $this->nullableString($input['state'] ?? null),
            'postal_code' => trim((string) ($input['postal_code'] ?? '')),
            'country' => strtoupper(trim((string) ($input['country'] ?? 'US'))),
            'baladiya_id' => $baladiya?->id,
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
