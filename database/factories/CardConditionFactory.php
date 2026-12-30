<?php

namespace Database\Factories;

use App\Models\CardCondition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CardCondition>
 */
class CardConditionFactory extends Factory
{
    public function definition(): array
    {
        $words = fake()->unique()->words(2);
        $name = is_array($words) ? implode(' ', $words) : $words;

        return [
            'name' => ucfirst($name),
            'abbreviation' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name) ?? 'NM', 0, 2)),
            'sort_order' => 0,
        ];
    }
}
