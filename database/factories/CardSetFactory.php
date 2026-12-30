<?php

namespace Database\Factories;

use App\Models\CardSet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CardSet>
 */
class CardSetFactory extends Factory
{
    public function definition(): array
    {
        $words = fake()->unique()->words(3);
        $name = is_array($words) ? implode(' ', $words) : $words;

        return [
            'name' => Str::title($name),
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'release_date' => now()->subYear()->toDateString(),
            'description' => null,
            'total_cards' => 0,
            'is_active' => true,
        ];
    }
}
