<?php

namespace Database\Factories;

use App\Models\CardRarity;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CardRarity>
 */
class CardRarityFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'name' => Str::title($name),
            'abbreviation' => strtoupper(substr($name, 0, 3)),
            'sort_order' => 0,
        ];
    }
}
