<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'email' => fake()->safeEmail(),
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'currency' => 'USD',
            'subtotal_cents' => 1000,
            'discount_total_cents' => 0,
            'shipping_total_cents' => 0,
            'tax_total_cents' => 0,
            'grand_total_cents' => 1000,
            'placed_at' => now(),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Confirmed, 'confirmed_at' => now()]);
    }

    public function processing(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Processing, 'confirmed_at' => now(), 'processing_at' => now()]);
    }

    public function packed(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Packed, 'confirmed_at' => now(), 'processing_at' => now(), 'packed_at' => now()]);
    }

    public function shipped(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Shipped, 'confirmed_at' => now(), 'processing_at' => now(), 'packed_at' => now(), 'shipped_at' => now()]);
    }

    public function delivered(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Delivered, 'confirmed_at' => now(), 'processing_at' => now(), 'packed_at' => now(), 'shipped_at' => now(), 'delivered_at' => now()]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
    }

    public function refunded(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Refunded, 'refunded_at' => now(), 'payment_status' => PaymentStatus::Refunded]);
    }

    public function paid(): static
    {
        return $this->state(fn (): array => ['payment_status' => PaymentStatus::Paid]);
    }
}
