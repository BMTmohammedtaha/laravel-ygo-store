<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImage>
 */
class ProductImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'path' => 'products/'.fake()->uuid().'.webp',
            'thumb_path' => null,
            'alt' => fake()->sentence(3),
            'width' => 600,
            'height' => 800,
            'is_primary' => false,
            'sort_order' => 0,
        ];
    }
}
