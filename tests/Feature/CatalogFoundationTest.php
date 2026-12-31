<?php

namespace Tests\Feature;

use App\Enums\InventoryMovementType;
use App\Enums\ProductAvailability;
use App\Enums\ProductType;
use App\Exceptions\InsufficientStockException;
use App\Models\Card;
use App\Models\CardSet;
use App\Models\Product;
use App\Services\Content\StoreSettingService;
use App\Services\Inventory\InventoryService;
use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_catalog_product_factory_state_creates_its_detail(): void
    {
        foreach ([
            ProductType::Single->value => 'singleDetail',
            ProductType::Deck->value => 'deck',
            ProductType::Set->value => 'setDetail',
            ProductType::Sealed->value => 'sealedDetail',
            ProductType::Lot->value => 'lotDetail',
            ProductType::Accessory->value => 'accessoryDetail',
        ] as $type => $relation) {
            $state = $type === 'set' ? 'setProductSet' : $type;
            $product = Product::factory()->{$state}()->create();

            $this->assertSame($type, $product->type->value);
            $this->assertNotNull($product->{$relation});
        }
    }

    public function test_inventory_changes_are_balanced_and_cannot_go_negative(): void
    {
        $product = Product::factory()->withStock(4)->create();
        $service = app(InventoryService::class);
        $movement = $service->decrement($product, 2, InventoryMovementType::Sale, 'test sale');

        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertSame($movement->quantity_after, $movement->quantity_before + $movement->quantity_delta);
        $this->assertSame(2, $movement->quantity_after);

        try {
            $service->decrement($product, 3, InventoryMovementType::Sale);
            $this->fail('Expected insufficient stock exception.');
        } catch (InsufficientStockException) {
            $this->assertSame(2, $product->fresh()->stock_quantity);
            $this->assertSame(1, $product->inventoryMovements()->count());
        }
    }

    public function test_inventory_set_and_increment_write_each_delta(): void
    {
        $product = Product::factory()->withStock(0)->create();
        $service = app(InventoryService::class);

        $service->setStock($product, 5, InventoryMovementType::Initial);
        $service->increment($product, 2, InventoryMovementType::Import);

        $this->assertSame(7, $product->fresh()->stock_quantity);
        $this->assertSame([5, 2], $product->inventoryMovements()->orderBy('id')->pluck('quantity_delta')->all());
    }

    public function test_catalog_relationships_scopes_and_slug_suffixes_work(): void
    {
        $firstSet = CardSet::factory()->create(['name' => 'Example Set']);
        $secondSet = CardSet::factory()->create(['name' => 'Example Set']);
        $product = Product::factory()->single()->active()->create(['name' => 'Blue Card']);
        $printing = $product->singleDetail->cardPrinting;

        $this->assertSame('example-set', $firstSet->slug);
        $this->assertSame('example-set-2', $secondSet->slug);
        $this->assertSame($product->id, $printing->product->id);
        $this->assertSame($product->id, Product::active()->inStock()->ofType(ProductType::Single)->search('Blue')->firstOrFail()->id);
        $this->assertSame($printing->card_id, $printing->card->id);
        $this->assertContains($printing->set->id, $printing->card->sets->modelKeys());
    }

    public function test_deck_and_lot_relations_expose_composition_items(): void
    {
        $deck = Product::factory()->deck()->create();
        $lot = Product::factory()->lot()->create();
        $card = Card::factory()->create();
        $lot->lotItems()->create(['card_id' => $card->id, 'quantity' => 3, 'sort_order' => 0]);

        $this->assertCount(1, $deck->deck->deckCards);
        $this->assertSame($card->id, $lot->lotItems->firstOrFail()->card->id);
    }

    public function test_availability_uses_product_override_or_store_default(): void
    {
        app(StoreSettingService::class)->set('inventory.low_stock_threshold', 4);
        $default = Product::factory()->withStock(4)->create();
        $override = Product::factory()->withStock(3)->create(['low_stock_threshold' => 2]);

        $this->assertSame(ProductAvailability::LowStock, $default->availability());
        $this->assertSame(ProductAvailability::InStock, $override->availability());
    }

    public function test_reference_data_seeder_is_idempotent(): void
    {
        $seeder = app(ReferenceDataSeeder::class);
        $seeder->run();
        $counts = [
            DB::table('card_conditions')->count(),
            DB::table('card_rarities')->count(),
            DB::table('languages')->count(),
            DB::table('archetypes')->count(),
        ];
        $seeder->run();

        $this->assertSame($counts, [
            DB::table('card_conditions')->count(),
            DB::table('card_rarities')->count(),
            DB::table('languages')->count(),
            DB::table('archetypes')->count(),
        ]);
    }

    public function test_demo_catalog_seeder_is_idempotent_and_creates_all_types(): void
    {
        $seeder = app(DemoCatalogSeeder::class);
        $seeder->run();
        $seeder->run();

        $this->assertSame(6, Product::query()->where('sku', 'like', 'DEMO-%')->count());
        foreach (ProductType::cases() as $type) {
            $product = Product::query()->where('sku', 'DEMO-'.$type->value)->firstOrFail();
            $this->assertNotNull($product->resolveDetail());
            $this->assertGreaterThanOrEqual(0, $product->stock_quantity);
        }
    }
}
