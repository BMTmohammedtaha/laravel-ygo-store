<?php

namespace Database\Factories;

use App\Enums\CouponScope;
use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('SAVE-####')),
            'description' => fake()->sentence(),
            'type' => CouponType::Fixed,
            'value' => 500,
            'min_order_cents' => null,
            'max_discount_cents' => null,
            'usage_limit' => null,
            'per_user_limit' => 1,
            'scope' => CouponScope::All,
            'starts_at' => null,
            'expires_at' => null,
            'is_active' => true,
        ];
    }

    public function percentage(int $valueBps, ?int $maxDiscountCents = null): static
    {
        return $this->state(fn (): array => [
            'type' => CouponType::Percentage,
            'value' => $valueBps,
            'max_discount_cents' => $maxDiscountCents,
        ]);
    }

    public function fixed(int $cents): static
    {
        return $this->state(fn (): array => [
            'type' => CouponType::Fixed,
            'value' => $cents,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subDay()]);
    }

    public function forProducts(): static
    {
        return $this->state(fn (): array => ['scope' => CouponScope::Products]);
    }

    public function forCategories(): static
    {
        return $this->state(fn (): array => ['scope' => CouponScope::Categories]);
    }
}
