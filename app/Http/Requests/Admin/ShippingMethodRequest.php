<?php

namespace App\Http\Requests\Admin;

use App\Models\ShippingMethod;
use App\Support\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class ShippingMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('shipping.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Str::lower(trim($this->input('code')))]);
        }

        foreach (['description', 'free_over'] as $nullable) {
            if ($this->input($nullable) === '') {
                $this->merge([$nullable => null]);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var ShippingMethod|null $method */
        $method = $this->route('shipping_method');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('shipping_methods', 'name')->ignore($method?->id)],
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('shipping_methods', 'code')->ignore($method?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'rate' => [
                'required',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) && ! is_numeric($value)) {
                        $fail('Enter a valid shipping rate.');

                        return;
                    }
                    try {
                        Money::parseToCents(trim((string) $value));
                    } catch (InvalidArgumentException) {
                        $fail('Shipping rate must be 0 or greater with up to 2 decimal places.');
                    }
                },
            ],
            'free_over' => [
                'nullable',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null) {
                        return;
                    }
                    if (! is_string($value) && ! is_numeric($value)) {
                        $fail('Enter a valid free-shipping threshold.');

                        return;
                    }
                    try {
                        Money::parseToCents(trim((string) $value));
                    } catch (InvalidArgumentException) {
                        $fail('Free-shipping threshold must be 0 or greater with up to 2 decimal places.');
                    }
                },
            ],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function shippingPayload(): array
    {
        $data = $this->validated();

        return [
            'name' => trim((string) $data['name']),
            'code' => Str::lower(trim((string) $data['code'])),
            'description' => $data['description'] ?? null,
            'rate_cents' => Money::parseToCents(trim((string) $data['rate'])),
            'free_over_cents' => isset($data['free_over'])
                ? Money::parseToCents(trim((string) $data['free_over']))
                : null,
            'is_active' => (bool) $data['is_active'],
            'sort_order' => (int) $data['sort_order'],
        ];
    }
}
