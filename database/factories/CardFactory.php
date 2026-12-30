<?php

namespace Database\Factories;

use App\Enums\CardType;
use App\Models\Card;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Card>
 */
class CardFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'card_type' => CardType::EffectMonster,
            'monster_type' => 'Warrior',
            'attribute' => null,
            'level' => 4,
            'atk' => 1800,
            'def' => 1200,
            'card_text' => fake()->sentence(),
            'description' => null,
            'status' => Card::STATUS_ACTIVE,
        ];
    }

    public function pendingPurchase(): static
    {
        return $this->state(fn (): array => [
            'status' => Card::STATUS_PENDING_PURCHASE,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => [
            'status' => Card::STATUS_ARCHIVED,
        ]);
    }
}
