<?php

namespace Database\Factories;

use App\Enums\InventoryMovementType;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InventoryMovement> */
class InventoryMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory()->withStock(1),
            'quantity_delta' => 1,
            'quantity_before' => 0,
            'quantity_after' => 1,
            'type' => InventoryMovementType::Initial,
            'reason' => null,
            'reference_type' => null,
            'reference_id' => null,
            'user_id' => null,
        ];
    }
}
