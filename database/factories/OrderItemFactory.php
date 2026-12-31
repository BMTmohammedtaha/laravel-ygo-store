<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        $price = fake()->numberBetween(100, 50000);

        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'card_id' => null,
            'product_name' => fake()->words(3, true),
            'product_slug' => fake()->slug(),
            'sku' => strtoupper(fake()->unique()->bothify('ITEM-####-??')),
            'product_type' => 'single',
            'unit_price_cents' => $price,
            'quantity' => 1,
            'line_total_cents' => $price,
            'product_snapshot' => [],
        ];
    }
}
