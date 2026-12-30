<?php

namespace Database\Factories;

use App\Models\CardCondition;
use App\Models\CardPrinting;
use App\Models\Product;
use App\Models\ProductSingleDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductSingleDetail>
 */
class ProductSingleDetailFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'card_printing_id' => CardPrinting::factory(),
            'condition_id' => CardCondition::factory(),
        ];
    }
}
