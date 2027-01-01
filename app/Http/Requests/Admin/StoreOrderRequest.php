<?php

namespace App\Http\Requests\Admin;

use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('orders.create') === true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('billing_same_as_shipping')) {
            $this->merge(['billing_same_as_shipping' => true]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $gateways = app(PaymentGatewayManager::class)->enabledKeys();

        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
            ],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'admin_note' => ['nullable', 'string', 'max:1000'],

            'shipping_method_id' => [
                'required',
                'integer',
                Rule::exists('shipping_methods', 'id')->where('is_active', true),
            ],
            'delivery_type' => ['required', Rule::in(['home_delivery', 'stopdesk'])],
            'payment_method' => ['required', 'string', Rule::in($gateways)],

            'shipping' => ['required', 'array'],
            'shipping.first_name' => ['required', 'string', 'max:100'],
            'shipping.last_name' => ['required', 'string', 'max:100'],
            'shipping.company' => ['nullable', 'string', 'max:150'],
            'shipping.phone' => ['nullable', 'string', 'max:30'],
            'shipping.line_1' => ['required', 'string', 'max:255'],
            'shipping.line_2' => ['nullable', 'string', 'max:255'],
            'shipping.city' => [Rule::requiredIf(fn (): bool => strtoupper((string) $this->input('shipping.country')) !== 'DZ'), 'nullable', 'string', 'max:120'],
            'shipping.state' => ['nullable', 'string', 'max:120'],
            'shipping.wilaya_id' => [Rule::requiredIf(fn (): bool => strtoupper((string) $this->input('shipping.country')) === 'DZ'), 'nullable', 'integer', 'exists:wilayas,id'],
            'shipping.baladiya_id' => [
                Rule::requiredIf(fn (): bool => strtoupper((string) $this->input('shipping.country')) === 'DZ'),
                'nullable',
                'integer',
                Rule::exists('baladiyas', 'id')->where(fn ($query) => $query->where('wilaya_id', $this->input('shipping.wilaya_id'))),
            ],
            'shipping.postal_code' => ['required', 'string', 'max:20'],
            'shipping.country' => ['required', 'string', 'size:2'],

            'billing_same_as_shipping' => ['sometimes', 'boolean'],
            'billing' => [Rule::requiredIf(fn (): bool => ! $this->boolean('billing_same_as_shipping')), 'array'],
            'billing.first_name' => [Rule::requiredIf(fn (): bool => ! $this->boolean('billing_same_as_shipping')), 'nullable', 'string', 'max:100'],
            'billing.last_name' => [Rule::requiredIf(fn (): bool => ! $this->boolean('billing_same_as_shipping')), 'nullable', 'string', 'max:100'],
            'billing.company' => ['nullable', 'string', 'max:150'],
            'billing.phone' => ['nullable', 'string', 'max:30'],
            'billing.line_1' => [Rule::requiredIf(fn (): bool => ! $this->boolean('billing_same_as_shipping')), 'nullable', 'string', 'max:255'],
            'billing.line_2' => ['nullable', 'string', 'max:255'],
            'billing.city' => [Rule::requiredIf(fn (): bool => ! $this->boolean('billing_same_as_shipping')), 'nullable', 'string', 'max:120'],
            'billing.state' => ['nullable', 'string', 'max:120'],
            'billing.postal_code' => [Rule::requiredIf(fn (): bool => ! $this->boolean('billing_same_as_shipping')), 'nullable', 'string', 'max:20'],
            'billing.country' => [Rule::requiredIf(fn (): bool => ! $this->boolean('billing_same_as_shipping')), 'nullable', 'string', 'size:2'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price_override_cents' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
