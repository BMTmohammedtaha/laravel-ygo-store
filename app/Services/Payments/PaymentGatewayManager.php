<?php

namespace App\Services\Payments;

use App\Contracts\Payments\PaymentGateway;
use App\Services\Content\StoreSettingService;
use App\Services\Payments\Gateways\CashOnDeliveryGateway;
use App\Services\Payments\Gateways\ManualGateway;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentGatewayManager
{
    /** @var array<string, PaymentGateway> */
    private array $gateways;

    public function __construct(
        StoreSettingService $settings,
        ManualGateway $manual,
        CashOnDeliveryGateway $cashOnDelivery,
    ) {
        $this->gateways = [
            $manual->key() => $manual,
            $cashOnDelivery->key() => $cashOnDelivery,
        ];
        $this->settings = $settings;
    }

    private readonly StoreSettingService $settings;

    /** @return list<string> */
    public function knownKeys(): array
    {
        return array_keys($this->gateways);
    }

    /** @return list<PaymentGateway> */
    public function known(): array
    {
        return array_values($this->gateways);
    }

    /** @return list<string> */
    public function enabledKeys(): array
    {
        $configured = $this->settings->get('payments.enabled_methods', array_keys($this->gateways));
        $keys = is_array($configured) ? $configured : array_keys($this->gateways);

        return array_values(array_filter(
            array_map(fn ($key): string => is_string($key) ? $key : '', $keys),
            fn (string $key): bool => $key !== '' && array_key_exists($key, $this->gateways),
        ));
    }

    /** @return list<PaymentGateway> */
    public function enabled(): array
    {
        return array_map(fn (string $key): PaymentGateway => $this->gateways[$key], $this->enabledKeys());
    }

    public function find(string $key): ?PaymentGateway
    {
        return in_array($key, $this->enabledKeys(), true) ? ($this->gateways[$key] ?? null) : null;
    }

    public function findAny(string $key): ?PaymentGateway
    {
        return $this->gateways[$key] ?? null;
    }

    public function labelForKey(string $key): string
    {
        $gateway = $this->findAny($key);

        return $gateway !== null ? $gateway->name() : Str::headline($key);
    }

    public function resolve(string $key): PaymentGateway
    {
        $gateway = $this->find($key);

        if ($gateway === null) {
            throw ValidationException::withMessages([
                'payment_method' => 'The selected payment method is not available.',
            ]);
        }

        return $gateway;
    }
}
