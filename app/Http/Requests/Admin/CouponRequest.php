<?php

namespace App\Http\Requests\Admin;

use App\Enums\CouponScope;
use App\Enums\CouponType;
use App\Models\Coupon;
use App\Support\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('marketing.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }

        foreach (['description', 'min_order', 'max_discount', 'usage_limit', 'per_user_limit', 'starts_at', 'expires_at'] as $nullable) {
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
        /** @var Coupon|null $coupon */
        $coupon = $this->route('coupon');
        $type = $this->input('type');
        $hasStartsAt = filled($this->input('starts_at'));

        return [
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => [
                'required',
                function (string $attribute, mixed $value, Closure $fail) use ($type): void {
                    if (! is_string($value) && ! is_numeric($value)) {
                        $fail('Enter a valid discount value.');

                        return;
                    }

                    $raw = trim((string) $value);

                    if ($type === CouponType::Percentage->value) {
                        try {
                            $bps = Money::percentToBps($raw);
                        } catch (InvalidArgumentException) {
                            $fail('Enter a percentage between 0.01 and 100 with up to 2 decimal places.');

                            return;
                        }

                        if ($bps < 1) {
                            $fail('Percentage discount must be at least 0.01%.');
                        }
                    } else {
                        try {
                            $cents = Money::parseToCents($raw);
                        } catch (InvalidArgumentException) {
                            $fail('Enter a valid amount with up to 2 decimal places.');

                            return;
                        }

                        if ($cents < 1) {
                            $fail('Fixed discount must be at least 0.01.');
                        }
                    }
                },
            ],
            'min_order' => [
                'nullable',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null) {
                        return;
                    }
                    try {
                        Money::parseToCents(is_string($value) || is_int($value) || is_float($value) ? $value : (string) $value);
                    } catch (InvalidArgumentException) {
                        $fail('Enter a valid minimum order amount with up to 2 decimal places.');
                    }
                },
            ],
            'max_discount' => [
                'nullable',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null) {
                        return;
                    }
                    try {
                        $cents = Money::parseToCents(is_string($value) || is_int($value) || is_float($value) ? $value : (string) $value);
                        if ($cents < 1) {
                            $fail('Maximum discount must be at least 0.01.');
                        }
                    } catch (InvalidArgumentException) {
                        $fail('Enter a valid maximum discount amount with up to 2 decimal places.');
                    }
                },
            ],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'scope' => ['required', Rule::enum(CouponScope::class)],
            'product_ids' => ['required_if:scope,products', 'array'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
            'category_ids' => ['required_if:scope,categories', 'array'],
            'category_ids.*' => ['integer', 'distinct', 'exists:product_categories,id'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => $hasStartsAt ? ['nullable', 'date', 'after:starts_at'] : ['nullable', 'date'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array{attributes: array<string, mixed>, product_ids: list<int>, category_ids: list<int>}
     */
    public function couponPayload(): array
    {
        $data = $this->validated();
        $type = CouponType::from((string) $data['type']);
        $scope = CouponScope::from((string) $data['scope']);

        try {
            $value = $type === CouponType::Percentage
                ? Money::percentToBps((string) $data['value'])
                : Money::parseToCents((string) $data['value']);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['value' => $exception->getMessage()]);
        }

        $minOrderCents = isset($data['min_order'])
            ? Money::parseToCents((string) $data['min_order'])
            : null;
        $maxDiscountCents = isset($data['max_discount'])
            ? Money::parseToCents((string) $data['max_discount'])
            : null;

        $productIds = $scope === CouponScope::Products
            ? array_values(array_unique(array_map('intval', $data['product_ids'] ?? [])))
            : [];
        $categoryIds = $scope === CouponScope::Categories
            ? array_values(array_unique(array_map('intval', $data['category_ids'] ?? [])))
            : [];

        return [
            'attributes' => [
                'code' => strtoupper(trim((string) $data['code'])),
                'description' => $data['description'] ?? null,
                'type' => $type,
                'value' => $value,
                'min_order_cents' => $minOrderCents,
                'max_discount_cents' => $maxDiscountCents,
                'usage_limit' => isset($data['usage_limit']) ? (int) $data['usage_limit'] : null,
                'per_user_limit' => isset($data['per_user_limit']) ? (int) $data['per_user_limit'] : null,
                'scope' => $scope,
                'starts_at' => $data['starts_at'] ?? null,
                'expires_at' => $data['expires_at'] ?? null,
                'is_active' => (bool) $data['is_active'],
            ],
            'product_ids' => $productIds,
            'category_ids' => $categoryIds,
        ];
    }
}
