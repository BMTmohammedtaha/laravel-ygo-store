<?php

namespace Database\Factories;

use App\Enums\CardEdition;
use App\Models\Card;
use App\Models\CardPrinting;
use App\Models\CardRarity;
use App\Models\CardSet;
use App\Models\Language;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CardPrinting>
 */
class CardPrintingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'card_id' => Card::factory(),
            'card_set_id' => CardSet::factory(),
            'set_code' => strtoupper(fake()->unique()->lexify('???-???')).'-'.fake()->numerify('###'),
            'card_number' => fake()->unique()->numerify('###'),
            'rarity_id' => CardRarity::factory(),
            'language_id' => Language::factory(),
            'edition' => CardEdition::FirstEdition,
        ];
    }
}
