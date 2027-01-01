<?php

namespace App\Data;

final readonly class PlaceOrderData
{
    /**
     * @param  array<string, mixed>|null  $shipping
     * @param  array<string, mixed>|null  $billing
     */
    public function __construct(
        public int $shippingMethodId,
        public string $paymentMethod,
        public ?int $shippingAddressId = null,
        public ?array $shipping = null,
        public bool $billingSameAsShipping = true,
        public ?int $billingAddressId = null,
        public ?array $billing = null,
        public ?string $customerNote = null,
        public string $deliveryType = 'home_delivery',
        public ?int $zrDeskId = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $same = array_key_exists('billing_same_as_shipping', $data)
            ? (bool) $data['billing_same_as_shipping']
            : true;

        return new self(
            shippingMethodId: (int) ($data['shipping_method_id'] ?? 0),
            paymentMethod: (string) ($data['payment_method'] ?? ''),
            shippingAddressId: isset($data['shipping_address_id']) ? (int) $data['shipping_address_id'] : null,
            shipping: is_array($data['shipping'] ?? null) ? $data['shipping'] : null,
            billingSameAsShipping: $same,
            billingAddressId: isset($data['billing_address_id']) ? (int) $data['billing_address_id'] : null,
            billing: is_array($data['billing'] ?? null) ? $data['billing'] : null,
            customerNote: isset($data['customer_note']) && trim((string) $data['customer_note']) !== ''
                ? trim((string) $data['customer_note'])
                : null,
            deliveryType: (string) ($data['delivery_type'] ?? 'home_delivery'),
            zrDeskId: isset($data['zr_desk_id']) ? (int) $data['zr_desk_id'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'shipping_method_id' => $this->shippingMethodId,
            'payment_method' => $this->paymentMethod,
            'shipping_address_id' => $this->shippingAddressId,
            'shipping' => $this->shipping,
            'billing_same_as_shipping' => $this->billingSameAsShipping,
            'billing_address_id' => $this->billingAddressId,
            'billing' => $this->billing,
            'customer_note' => $this->customerNote,
            'delivery_type' => $this->deliveryType,
            'zr_desk_id' => $this->zrDeskId,
        ];
    }
}
