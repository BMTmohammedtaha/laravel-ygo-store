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
}
