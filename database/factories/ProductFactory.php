<?php

namespace Database\Factories;

use App\Enums\AccessoryType;
use App\Enums\CardEdition;
use App\Enums\DeckZone;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\SealedType;
use App\Models\AccessoryDetail;
use App\Models\Card;
use App\Models\CardCondition;
use App\Models\CardPrinting;
use App\Models\CardSet;
use App\Models\Deck;
use App\Models\DeckCard;
use App\Models\Language;
use App\Models\LotDetail;
use App\Models\Product;
use App\Models\ProductSetDetail;
use App\Models\ProductSingleDetail;
use App\Models\SealedProductDetail;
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

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => ProductStatus::Active]);
    }

    public function single(): static
    {
        return $this->withDetail(ProductType::Single);
    }

    public function deck(): static
    {
        return $this->withDetail(ProductType::Deck);
    }

    public function setProductSet(): static
    {
        return $this->withDetail(ProductType::Set);
    }

    public function sealed(): static
    {
        return $this->withDetail(ProductType::Sealed);
    }

    public function lot(): static
    {
        return $this->withDetail(ProductType::Lot);
    }

    public function accessory(): static
    {
        return $this->withDetail(ProductType::Accessory);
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

    private function createDeckDetail(Product $product): void
    {
        Deck::query()->create([
            'product_id' => $product->id,
            'description' => null,
            'format' => null,
        ]);

        $card = Card::factory()->create();
        DeckCard::query()->create([
            'deck_id' => $product->id,
            'card_id' => $card->id,
            'zone' => DeckZone::Main,
            'quantity' => 1,
        ]);
    }

    private function withDetail(ProductType $type): static
    {
        return $this->state(fn (): array => ['type' => $type])->afterCreating(function (Product $product) use ($type): void {
            match ($type) {
                ProductType::Single => ProductSingleDetail::query()->create([
                    'product_id' => $product->id,
                    'card_printing_id' => CardPrinting::factory()->create()->id,
                    'condition_id' => CardCondition::factory()->create()->id,
                ]),
                ProductType::Deck => $this->createDeckDetail($product),
                ProductType::Set => ProductSetDetail::query()->create([
                    'product_id' => $product->id,
                    'card_set_id' => CardSet::factory()->create()->id,
                    'includes_full_set' => true,
                ]),
                ProductType::Sealed => SealedProductDetail::query()->create([
                    'product_id' => $product->id,
                    'card_set_id' => CardSet::factory()->create()->id,
                    'sealed_type' => SealedType::BoosterBox,
                    'language_id' => Language::factory()->create()->id,
                    'edition' => CardEdition::FirstEdition,
                ]),
                ProductType::Lot => LotDetail::query()->create([
                    'product_id' => $product->id,
                    'card_count' => 10,
                ]),
                ProductType::Accessory => AccessoryDetail::query()->create([
                    'product_id' => $product->id,
                    'accessory_type' => AccessoryType::Sleeves,
                ]),
            };
        });
    }
}
