<?php

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'carrier' => 'Test Carrier',
            'service' => 'Tracked',
            'tracking_number' => strtoupper(fake()->bothify('TRK########')),
            'tracking_url' => 'https://example.com/track',
            'status' => ShipmentStatus::Shipped,
            'shipped_at' => now(),
            'delivered_at' => null,
            'notes' => null,
        ];
    }

    public function delivered(): static
    {
        return $this->state(fn (): array => [
            'status' => ShipmentStatus::Delivered,
            'delivered_at' => now(),
        ]);
    }
}
