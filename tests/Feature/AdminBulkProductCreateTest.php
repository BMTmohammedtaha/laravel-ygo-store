<?php

namespace Tests\Feature\Admin;

use App\Enums\ProductStatus;
use App\Models\CardCondition;
use App\Models\CardPrinting;
use App\Models\Language;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminBulkProductCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_bulk_create_page(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/admin/products/bulk-create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/products/bulk-create')
                ->has('statuses')
                ->has('languages'));
    }

    public function test_non_admin_cannot_access_bulk_create_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::CUSTOMER);

        $this->actingAs($user)
            ->get('/admin/products/bulk-create')
            ->assertForbidden();
    }

    public function test_guest_cannot_access_bulk_create_page(): void
    {
        $this->get('/admin/products/bulk-create')->assertRedirect('/login');
    }

    public function test_admin_can_bulk_create_products_from_printing_codes(): void
    {
        Http::fake([
            'https://db.ygoprodeck.com/api/v7/cardsetsinfo.php?setcode=SDK-EN009' => Http::response([
                [
                    'id' => 12345,
                    'set_code' => 'SDK-EN009',
                    'set_name' => 'Soul of the Duelist',
                    'set_rarity' => 'Common',
                    'set_rarity_code' => '(C)',
                ],
            ]),
            'https://db.ygoprodeck.com/api/v7/cardinfo.php?id=12345' => Http::response([
                'data' => [
                    [
                        'id' => 12345,
                        'name' => 'Dark Magician',
                        'type' => 'Spellcaster/Effect',
                        'frameType' => 'effect',
                        'desc' => 'A powerful spellcaster monster.',
                        'race' => 'Spellcaster',
                        'attribute' => 'DARK',
                        'level' => 7,
                        'atk' => 2500,
                        'def' => 2100,
                        'card_images' => [
                            ['image_url' => 'https://images.ygoprodeck.com/images/cards/12345.jpg'],
                        ],
                    ],
                ],
            ]),
        ]);

        $admin = $this->admin();
        $language = Language::query()->create(['code' => 'EN', 'name' => 'English', 'is_active' => true, 'sort_order' => 1]);
        CardCondition::query()->create(['name' => 'Near Mint', 'slug' => 'near-mint', 'abbreviation' => 'NM', 'sort_order' => 1]);

        $response = $this->actingAs($admin)->post('/admin/products/bulk-create', [
            'rows' => [
                [
                    'printing_code' => 'SDK-EN009',
                    'name' => '',
                    'price' => '15.50',
                    'status' => 'active',
                    'quantity' => 5,
                    'image_url' => '',
                ],
            ],
        ]);

        $response->assertRedirect('/admin/products')->assertSessionHas('success');

        $product = Product::query()->where('sku', 'LIKE', 'YGO-%')->firstOrFail();
        $this->assertSame('Dark Magician', $product->name);
        $this->assertSame(1550, $product->price_cents);
        $this->assertSame(ProductStatus::Active->value, $product->status->value);
        $this->assertSame(5, $product->stock_quantity);
        $this->assertNotNull($product->singleDetail);
        $this->assertNotNull($product->singleDetail->cardPrinting);

        $printing = CardPrinting::query()->where('card_number', '009')->firstOrFail();
        $this->assertSame('SDK-EN009', $printing->set_code);
        $this->assertSame('EN', $printing->language->code);
        $this->assertSame('unlimited', $printing->edition->value);

        $this->assertDatabaseHas('card_sets', ['code' => 'SDK']);
        $this->assertDatabaseHas('cards', ['ygoprodeck_id' => 12345, 'name' => 'Dark Magician']);
    }

    public function test_bulk_create_accepts_flexible_printing_codes(): void
    {
        Http::fake([
            'https://db.ygoprodeck.com/api/v7/cardsetsinfo.php?setcode=SDK-EN009' => Http::response([
                [
                    'id' => 11111,
                    'set_code' => 'SDK-EN009',
                    'set_name' => 'Set One',
                    'set_rarity' => 'Rare',
                    'set_rarity_code' => '(R)',
                ],
            ]),
            'https://db.ygoprodeck.com/api/v7/cardinfo.php?id=11111' => Http::response([
                'data' => [[
                    'id' => 11111, 'name' => 'Card One', 'type' => 'Spellcaster/Effect',
                    'frameType' => 'effect', 'desc' => '', 'race' => 'Spellcaster',
                    'attribute' => 'DARK', 'level' => 4, 'atk' => 1000, 'def' => 1000,
                    'card_images' => [['image_url' => 'https://images.ygoprodeck.com/images/cards/11111.jpg']],
                ]],
            ]),
            'https://db.ygoprodeck.com/api/v7/cardsetsinfo.php?setcode=SDK-EN010' => Http::response([
                [
                    'id' => 22222,
                    'set_code' => 'SDK-EN010',
                    'set_name' => 'Set One',
                    'set_rarity' => 'Common',
                    'set_rarity_code' => '(C)',
                ],
            ]),
            'https://db.ygoprodeck.com/api/v7/cardinfo.php?id=22222' => Http::response([
                'data' => [[
                    'id' => 22222, 'name' => 'Card Two', 'type' => 'Warrior/Effect',
                    'frameType' => 'effect', 'desc' => '', 'race' => 'Warrior',
                    'attribute' => 'EARTH', 'level' => 3, 'atk' => 800, 'def' => 800,
                    'card_images' => [['image_url' => 'https://images.ygoprodeck.com/images/cards/22222.jpg']],
                ]],
            ]),
        ]);

        $admin = $this->admin();
        Language::query()->create(['code' => 'EN', 'name' => 'English', 'is_active' => true, 'sort_order' => 1]);
        CardCondition::query()->create(['name' => 'Near Mint', 'slug' => 'near-mint', 'abbreviation' => 'NM', 'sort_order' => 1]);

        $this->actingAs($admin)->post('/admin/products/bulk-create', [
            'rows' => [
                [
                    'printing_code' => 'SDK-EN009',
                    'price' => '10.00',
                    'status' => 'active',
                    'quantity' => 3,
                    'image_url' => '',
                ],
                [
                    'printing_code' => 'SDK-010',
                    'price' => '20.00',
                    'status' => 'draft',
                    'quantity' => 1,
                    'image_url' => '',
                ],
            ],
        ])->assertRedirect('/admin/products')->assertSessionHas('success');

        $this->assertSame(2, Product::query()->count());
        $this->assertDatabaseHas('products', ['name' => 'Card One']);
        $this->assertDatabaseHas('products', ['name' => 'Card Two']);
        $productOne = Product::query()->where('name', 'Card One')->firstOrFail();
        $productTwo = Product::query()->where('name', 'Card Two')->firstOrFail();
        $this->assertSame(1000, $productOne->price_cents);
        $this->assertSame(2000, $productTwo->price_cents);
        $this->assertStringStartsWith('YGO-', $productOne->sku);
        $this->assertStringStartsWith('YGO-', $productTwo->sku);
    }

    public function test_bulk_create_rolls_back_on_row_failure(): void
    {
        Http::fake([
            'https://db.ygoprodeck.com/api/v7/cardsetsinfo.php?setcode=SDK-EN009' => Http::response([
                [
                    'id' => 12345,
                    'set_code' => 'SDK-EN009',
                    'set_name' => 'Soul of the Duelist',
                    'set_rarity' => 'Common',
                    'set_rarity_code' => '(C)',
                ],
            ]),
            'https://db.ygoprodeck.com/api/v7/cardinfo.php?id=12345' => Http::response([
                'data' => [[
                    'id' => 12345, 'name' => 'Dark Magician', 'type' => 'Spellcaster/Effect',
                    'frameType' => 'effect', 'desc' => '', 'race' => 'Spellcaster',
                    'attribute' => 'DARK', 'level' => 7, 'atk' => 2500, 'def' => 2100,
                    'card_images' => [['image_url' => 'https://images.ygoprodeck.com/images/cards/12345.jpg']],
                ]],
            ]),
        ]);

        $admin = $this->admin();
        Language::query()->create(['code' => 'EN', 'name' => 'English', 'is_active' => true, 'sort_order' => 1]);
        CardCondition::query()->create(['name' => 'Near Mint', 'slug' => 'near-mint', 'abbreviation' => 'NM', 'sort_order' => 1]);

        $this->actingAs($admin)->post('/admin/products/bulk-create', [
            'rows' => [
                [
                    'printing_code' => 'SDK-EN009',
                    'price' => '10.00',
                    'status' => 'active',
                    'quantity' => 5,
                    'image_url' => '',
                ],
                [
                    'printing_code' => 'INVALID-CODE',
                    'price' => '20.00',
                    'status' => 'active',
                    'quantity' => 1,
                    'image_url' => '',
                ],
            ],
        ])->assertSessionHasErrors('rows.1.printing_code');

        $this->assertSame(0, Product::query()->count());
        $this->assertSame(0, CardPrinting::query()->count());
    }

    public function test_bulk_create_validates_row_fields(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/products/bulk-create', [
            'rows' => [
                [
                    'printing_code' => '',
                    'price' => 'not-a-price',
                    'status' => 'invalid',
                    'quantity' => -1,
                    'image_url' => 'not-a-url',
                ],
            ],
        ])->assertSessionHasErrors([
            'rows.0.printing_code',
            'rows.0.price',
            'rows.0.status',
            'rows.0.quantity',
            'rows.0.image_url',
        ]);

        $this->assertSame(0, Product::query()->count());
    }

    public function test_bulk_create_requires_at_least_one_row(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/products/bulk-create', [
            'rows' => [],
        ])->assertSessionHasErrors('rows');

        $this->assertSame(0, Product::query()->count());
    }

    public function test_bulk_create_uses_default_name_from_card(): void
    {
        Http::fake([
            'https://db.ygoprodeck.com/api/v7/cardsetsinfo.php?setcode=SDK-EN009' => Http::response([
                [
                    'id' => 12345,
                    'set_code' => 'SDK-EN009',
                    'set_name' => 'Soul of the Duelist',
                    'set_rarity' => 'Common',
                    'set_rarity_code' => '(C)',
                ],
            ]),
            'https://db.ygoprodeck.com/api/v7/cardinfo.php?id=12345' => Http::response([
                'data' => [[
                    'id' => 12345, 'name' => 'Blue-Eyes White Dragon', 'type' => 'Dragon/Effect',
                    'frameType' => 'effect', 'desc' => '', 'race' => 'Dragon',
                    'attribute' => 'LIGHT', 'level' => 8, 'atk' => 3000, 'def' => 2500,
                    'card_images' => [['image_url' => 'https://images.ygoprodeck.com/images/cards/12345.jpg']],
                ]],
            ]),
        ]);

        $admin = $this->admin();
        Language::query()->create(['code' => 'EN', 'name' => 'English', 'is_active' => true, 'sort_order' => 1]);
        CardCondition::query()->create(['name' => 'Near Mint', 'slug' => 'near-mint', 'abbreviation' => 'NM', 'sort_order' => 1]);

        $this->actingAs($admin)->post('/admin/products/bulk-create', [
            'rows' => [
                [
                    'printing_code' => 'SDK-EN009',
                    'name' => '',
                    'price' => '50.00',
                    'status' => 'draft',
                    'quantity' => 0,
                    'image_url' => '',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $product = Product::query()->firstOrFail();
        $this->assertSame('Blue-Eyes White Dragon', $product->name);
        $this->assertSame(ProductStatus::Draft->value, $product->status->value);
        $this->assertSame(0, $product->stock_quantity);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::ADMIN);

        return $user;
    }
}
