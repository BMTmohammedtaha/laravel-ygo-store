<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $words = fake()->unique()->words(3);
        $name = is_array($words) ? implode(' ', $words) : $words;

        return [
            'category_id' => null,
            'type' => ProductType::Single,
            'name' => Str::title($name),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####-??')),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'price_cents' => fake()->numberBetween(100, 50000),
            'original_price_cents' => null,
            'stock_quantity' => 5,
            'low_stock_threshold' => null,
            'status' => ProductStatus::Active,
            'is_featured' => false,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => ProductStatus::Draft,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => [
            'status' => ProductStatus::Archived,
        ]);
    }

    public function pendingPurchase(): static
    {
        return $this->state(fn (): array => [
            'status' => ProductStatus::PendingPurchase,
        ]);
    }

    public function withStock(int $quantity): static
    {
        return $this->state(fn (): array => [
            'stock_quantity' => $quantity,
        ]);
    }
}
