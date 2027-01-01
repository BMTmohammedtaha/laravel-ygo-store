<?php

namespace App\Http\Requests\Checkout;

use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $merge = $this->exists('delivery_type') ? [] : ['delivery_type' => 'home_delivery'];

        foreach (['shipping', 'billing'] as $group) {
            $address = $this->input($group);

            if (is_array($address) && isset($address['country']) && is_string($address['country'])) {
                $address['country'] = strtoupper(trim($address['country']));
                $merge[$group] = $address;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;
        $needsShippingFields = fn (): bool => ! $this->filled('shipping_address_id');
        $billingSameAsShipping = ! $this->has('billing_same_as_shipping') || $this->boolean('billing_same_as_shipping');
        $needsBillingFields = fn (): bool => ! $billingSameAsShipping
            && ! $this->filled('billing_address_id');

        $gateways = app(PaymentGatewayManager::class)->enabledKeys();

        return [
            'shipping_address_id' => [
                'nullable',
                'integer',
                Rule::exists('addresses', 'id')->where('user_id', $userId),
            ],
            'shipping' => [$needsShippingFields() ? 'required' : 'nullable', 'array'],
            'shipping.first_name' => [Rule::requiredIf($needsShippingFields), 'nullable', 'string', 'max:100'],
            'shipping.last_name' => [Rule::requiredIf($needsShippingFields), 'nullable', 'string', 'max:100'],
            'shipping.company' => ['nullable', 'string', 'max:150'],
            'shipping.phone' => ['nullable', 'string', 'max:30'],
            'shipping.line_1' => [Rule::requiredIf($needsShippingFields), 'nullable', 'string', 'max:255'],
            'shipping.line_2' => ['nullable', 'string', 'max:255'],
            'shipping.baladiya_id' => [Rule::requiredIf(fn (): bool => $needsShippingFields() && $this->input('shipping.country') === 'DZ'), 'nullable', 'integer', 'exists:baladiyas,id'],
            'shipping.city' => [Rule::requiredIf(fn (): bool => $needsShippingFields() && $this->input('shipping.country') !== 'DZ'), 'nullable', 'string', 'max:120'],
            'shipping.state' => ['nullable', 'string', 'max:120'],
            'shipping.postal_code' => [Rule::requiredIf($needsShippingFields), 'nullable', 'string', 'max:20'],
            'shipping.country' => [Rule::requiredIf($needsShippingFields), 'nullable', 'string', 'size:2'],
            'shipping.label' => ['nullable', 'string', 'max:100'],
            'shipping.save_address' => ['sometimes', 'boolean'],

            'billing_same_as_shipping' => ['sometimes', 'boolean'],
            'billing_address_id' => [
                'nullable',
                'integer',
                Rule::exists('addresses', 'id')->where('user_id', $userId),
            ],
            'billing' => [Rule::requiredIf($needsBillingFields), 'nullable', 'array'],
            'billing.first_name' => [Rule::requiredIf($needsBillingFields), 'nullable', 'string', 'max:100'],
            'billing.last_name' => [Rule::requiredIf($needsBillingFields), 'nullable', 'string', 'max:100'],
            'billing.company' => ['nullable', 'string', 'max:150'],
            'billing.phone' => ['nullable', 'string', 'max:30'],
            'billing.line_1' => [Rule::requiredIf($needsBillingFields), 'nullable', 'string', 'max:255'],
            'billing.line_2' => ['nullable', 'string', 'max:255'],
            'billing.baladiya_id' => [Rule::requiredIf(fn (): bool => $needsBillingFields() && $this->input('billing.country') === 'DZ'), 'nullable', 'integer', 'exists:baladiyas,id'],
            'billing.city' => [Rule::requiredIf(fn (): bool => $needsBillingFields() && $this->input('billing.country') !== 'DZ'), 'nullable', 'string', 'max:120'],
            'billing.state' => ['nullable', 'string', 'max:120'],
            'billing.postal_code' => [Rule::requiredIf($needsBillingFields), 'nullable', 'string', 'max:20'],
            'billing.country' => [Rule::requiredIf($needsBillingFields), 'nullable', 'string', 'size:2'],

            'shipping_method_id' => [
                'required',
                'integer',
                Rule::exists('shipping_methods', 'id')->where('is_active', true),
            ],
            'delivery_type' => ['required', Rule::in(['home_delivery', 'stopdesk'])],
            'zr_desk_id' => ['nullable', 'integer', 'exists:zr_desks,id', Rule::requiredIf($this->input('delivery_type') === 'stopdesk')],
            'payment_method' => ['required', 'string', Rule::in($gateways)],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
