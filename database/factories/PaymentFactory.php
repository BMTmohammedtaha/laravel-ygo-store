<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'method' => PaymentMethod::Manual,
            'gateway' => PaymentMethod::Manual->value,
            'status' => PaymentStatus::Pending,
            'amount_cents' => 1000,
            'refunded_amount_cents' => 0,
            'currency' => 'USD',
        ];
    }

    public function paid(?int $amountCents = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaymentStatus::Paid,
            'amount_cents' => $amountCents ?? (int) ($attributes['amount_cents'] ?? 1000),
            'paid_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (): array => ['status' => PaymentStatus::Failed]);
    }

    public function refunded(?int $amountCents = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaymentStatus::Refunded,
            'refunded_amount_cents' => $amountCents ?? (int) ($attributes['amount_cents'] ?? 1000),
            'refunded_at' => now(),
        ]);
    }

    public function partiallyRefunded(int $refundedCents): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentStatus::PartiallyRefunded,
            'refunded_amount_cents' => $refundedCents,
            'refunded_at' => now(),
        ]);
    }
}
