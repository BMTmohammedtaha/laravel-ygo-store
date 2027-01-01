<?php

namespace Tests\Feature;

use App\Models\CardCondition;
use App\Models\CardPrinting;
use App\Models\CardRarity;
use App\Models\CardSet;
use App\Models\Language;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_management_creates_all_types_and_records_initial_stock(): void
    {
        $admin = $this->admin();
        $references = $this->references();
        $rows = [
            ['type' => 'single', 'detail' => ['card_printing_id' => $references['printing']->id, 'condition_id' => $references['condition']->id]],
            ['type' => 'deck', 'detail' => ['format' => 'casual'], 'deck_cards' => [['card_id' => $references['printing']->card_id, 'card_printing_id' => $references['printing']->id, 'zone' => 'main', 'quantity' => 3]]],
            ['type' => 'set', 'detail' => ['card_set_id' => $references['set']->id, 'includes_full_set' => true]],
            ['type' => 'sealed', 'detail' => ['card_set_id' => $references['set']->id, 'sealed_type' => 'booster_box', 'language_id' => $references['language']->id, 'edition' => 'unlimited']],
            ['type' => 'lot', 'detail' => ['card_count' => 2], 'lot_items' => [['card_id' => $references['printing']->card_id, 'description' => '', 'quantity' => 2]]],
            ['type' => 'accessory', 'detail' => ['accessory_type' => 'sleeves', 'brand' => 'Store brand']],
        ];

        foreach ($rows as $index => $row) {
            $response = $this->actingAs($admin)->post('/admin/products', $row + [
                'name' => 'Managed '.$row['type'], 'sku' => 'MNG-'.$row['type'], 'price' => '12.50',
                'initial_stock' => $index === 0 ? 4 : 0, 'status' => 'draft', 'is_featured' => false,
            ]);
            $response->assertSessionHasNoErrors();
            $product = Product::query()->where('sku', 'MNG-'.$row['type'])->firstOrFail();
            $this->assertNotNull($product->resolveDetail());
            if ($index === 0) {
                $this->assertSame(4, $product->stock_quantity);
                $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'type' => 'initial', 'quantity_delta' => 4]);
            }
        }
    }

    public function test_product_update_keeps_type_and_stock_changes_use_inventory_route(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->single()->withStock(3)->create();
        $detail = $product->singleDetail;
        $payload = [
            'type' => 'single', 'name' => 'Renamed listing', 'sku' => $product->sku, 'slug' => $product->slug,
            'price' => '9.99', 'initial_stock' => 100, 'status' => 'active', 'is_featured' => false,
            'detail' => ['card_printing_id' => $detail->card_printing_id, 'condition_id' => $detail->condition_id],
        ];
        $this->actingAs($admin)->put('/admin/products/'.$product->ulid, $payload)->assertSessionHasNoErrors();
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertSame('9.99', number_format($product->fresh()->price_cents / 100, 2));
        $this->actingAs($admin)->post('/admin/products/'.$product->ulid.'/stock', ['delta' => -1, 'reason' => 'Count correction'])->assertSessionHasNoErrors();
        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'quantity_delta' => -1, 'reason' => 'Count correction']);
    }

    public function test_products_index_renders_without_images(): void
    {
        $admin = $this->admin();
        Product::factory()->count(3)->create();

        $this->actingAs($admin)->get('/admin/products')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/index')
            ->has('products.data', 3));
    }

    public function test_archive_restore_dashboard_and_customer_access_are_protected(): void
    {
        $product = Product::factory()->create();
        $this->get('/admin')->assertRedirect('/login');
        $customer = User::factory()->create();
        $customer->assignRole(Role::CUSTOMER);
        $this->actingAs($customer)->get('/admin')->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('stats.products_total', 1)
            ->where('stats.products_out_of_stock', 0)
            ->has('recent_products', 1));
        $this->actingAs($admin)->delete('/admin/products/'.$product->ulid)->assertRedirect('/admin/products');
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->actingAs($admin)->post('/admin/products/'.$product->ulid.'/restore')->assertSessionHasNoErrors();
        $this->assertNotSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_reference_pages_are_permission_protected_and_block_referenced_deletion(): void
    {
        $admin = $this->admin();
        $references = $this->references();
        $product = Product::factory()->single()->create();
        $product->singleDetail()->update(['condition_id' => $references['condition']->id]);
        $this->assertDatabaseHas('product_single_details', [
            'product_id' => $product->id,
            'condition_id' => $references['condition']->id,
        ]);
        $this->actingAs($admin)->get('/admin/cards')->assertOk();
        $this->actingAs($admin)->delete('/admin/conditions/'.$references['condition']->id)->assertSessionHasErrors('reference');
        $this->assertDatabaseHas('card_conditions', ['id' => $references['condition']->id]);
    }

    /** @return array{set: CardSet, language: Language, condition: CardCondition, printing: CardPrinting} */
    private function references(): array
    {
        $set = CardSet::factory()->create();
        $language = Language::factory()->create();
        $condition = CardCondition::factory()->create();
        $printing = CardPrinting::factory()->create([
            'card_set_id' => $set->id,
            'language_id' => $language->id,
            'rarity_id' => CardRarity::factory()->create()->id,
        ]);

        return compact('set', 'language', 'condition', 'printing');
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::ADMIN);

        return $user;
    }
}
