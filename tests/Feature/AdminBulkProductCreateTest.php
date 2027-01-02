<?php

namespace Tests\Feature\Admin;

use App\Enums\ProductStatus;
use App\Jobs\BulkCreateProductsJob;
use App\Models\BulkProductBatch;
use App\Models\Card;
use App\Models\CardCondition;
use App\Models\CardPrinting;
use App\Models\Language;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBulkProductCreateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_admin_can_access_bulk_create_page(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/admin/products/bulk-create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/products/bulk-create')
                ->has('statuses')
                ->has('languages')
                ->has('batches'));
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
        $this->fakeYgoProDeck([
            'SDK-EN009' => [
                'id' => 12345,
                'set_code' => 'SDK-EN009',
                'set_name' => 'Soul of the Duelist',
                'set_rarity' => 'Common',
                'name' => 'Dark Magician',
                'type' => 'Spellcaster/Effect',
                'frameType' => 'effect',
                'desc' => 'A powerful spellcaster monster.',
                'race' => 'Spellcaster',
                'attribute' => 'DARK',
                'level' => 7,
                'atk' => 2500,
                'def' => 2100,
            ],
        ]);

        $admin = $this->admin();
        $this->referenceData();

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

        $response->assertRedirect('/admin/products/bulk-create')->assertSessionHas('success');

        $product = Product::query()->where('sku', 'LIKE', 'YGO-%')->firstOrFail();
        $this->assertSame('Dark Magician', $product->name);
        $this->assertSame(1550, $product->price_cents);
        $this->assertSame(ProductStatus::Active->value, $product->status->value);
        $this->assertSame(5, $product->stock_quantity);
        $this->assertNotNull($product->singleDetail);
        $this->assertNotNull($product->singleDetail->cardPrinting);

        $printing = CardPrinting::query()->where('card_number', '009')->firstOrFail();
        $this->assertSame('SDK-EN009', $printing->set_code);
        $this->assertSame('en', $printing->language->code);
        $this->assertSame('unlimited', $printing->edition->value);

        $card = Card::query()->where('ygoprodeck_id', 12345)->firstOrFail();
        $this->assertSame('Dark Magician', $card->name);
        $this->assertSame(Card::STATUS_ACTIVE, $card->status);
        $this->assertNotNull($card->image_path);
        Storage::disk('public')->assertExists($card->image_path);

        $this->assertDatabaseHas('card_sets', ['code' => 'SDK']);
        $this->assertDatabaseHas('bulk_product_batches', ['status' => BulkProductBatch::STATUS_COMPLETED, 'created_rows' => 1, 'failed_rows' => 0]);
    }

    public function test_bulk_create_accepts_flexible_printing_codes(): void
    {
        $this->fakeYgoProDeck([
            'SDK-EN009' => [
                'id' => 11111,
                'set_code' => 'SDK-EN009',
                'set_name' => 'Set One',
                'set_rarity' => 'Rare',
                'name' => 'Card One',
                'type' => 'Spellcaster/Effect',
                'frameType' => 'effect',
                'desc' => '',
                'race' => 'Spellcaster',
                'attribute' => 'DARK',
                'level' => 4,
                'atk' => 1000,
                'def' => 1000,
            ],
            'SDK-EN010' => [
                'id' => 22222,
                'set_code' => 'SDK-EN010',
                'set_name' => 'Set One',
                'set_rarity' => 'Common',
                'name' => 'Card Two',
                'type' => 'Warrior/Effect',
                'frameType' => 'effect',
                'desc' => '',
                'race' => 'Warrior',
                'attribute' => 'EARTH',
                'level' => 3,
                'atk' => 800,
                'def' => 800,
            ],
        ]);

        $admin = $this->admin();
        $this->referenceData();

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
        ])->assertRedirect('/admin/products/bulk-create')->assertSessionHas('success');

        $this->assertSame(2, Product::query()->count());
        $this->assertDatabaseHas('products', ['name' => 'Card One']);
        $this->assertDatabaseHas('products', ['name' => 'Card Two']);
        $productOne = Product::query()->where('name', 'Card One')->firstOrFail();
        $productTwo = Product::query()->where('name', 'Card Two')->firstOrFail();
        $this->assertSame(1000, $productOne->price_cents);
        $this->assertSame(2000, $productTwo->price_cents);
        $this->assertStringStartsWith('YGO-', $productOne->sku);
        $this->assertStringStartsWith('YGO-', $productTwo->sku);
        $this->assertDatabaseHas('bulk_product_batches', ['status' => BulkProductBatch::STATUS_COMPLETED, 'created_rows' => 2]);
    }

    public function test_bulk_create_is_queued_with_pending_batch(): void
    {
        Queue::fake();

        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/products/bulk-create', [
            'rows' => [
                [
                    'printing_code' => 'SDK-EN009',
                    'price' => '10.00',
                    'status' => 'active',
                    'quantity' => 2,
                    'image_url' => '',
                ],
            ],
        ])->assertRedirect('/admin/products/bulk-create')->assertSessionHas('success');

        $batch = BulkProductBatch::query()->firstOrFail();
        $this->assertSame(BulkProductBatch::STATUS_PENDING, $batch->status);
        $this->assertSame(1, $batch->total_rows);
        $this->assertSame($admin->id, $batch->user_id);
        $this->assertSame(0, Product::query()->count());
        Queue::assertPushed(BulkCreateProductsJob::class, fn (BulkCreateProductsJob $job): bool => $job->batchId === $batch->id);
    }

    public function test_bulk_create_rolls_back_on_row_failure(): void
    {
        $this->fakeYgoProDeck([
            'SDK-EN009' => [
                'id' => 12345,
                'set_code' => 'SDK-EN009',
                'set_name' => 'Soul of the Duelist',
                'set_rarity' => 'Common',
                'name' => 'Dark Magician',
                'type' => 'Spellcaster/Effect',
                'frameType' => 'effect',
                'desc' => '',
                'race' => 'Spellcaster',
                'attribute' => 'DARK',
                'level' => 7,
                'atk' => 2500,
                'def' => 2100,
            ],
        ]);

        $admin = $this->admin();
        $this->referenceData();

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
        ])->assertRedirect('/admin/products/bulk-create')->assertSessionHas('success');

        $batch = BulkProductBatch::query()->firstOrFail();
        $this->assertSame(BulkProductBatch::STATUS_FAILED, $batch->status);
        $this->assertSame(2, $batch->failed_rows);
        $this->assertSame(0, $batch->created_rows);
        $this->assertArrayHasKey('rows.1.printing_code', $batch->errors);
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
        $this->assertSame(0, BulkProductBatch::query()->count());
    }

    public function test_bulk_create_requires_at_least_one_row(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/products/bulk-create', [
            'rows' => [],
        ])->assertSessionHasErrors('rows');

        $this->assertSame(0, Product::query()->count());
        $this->assertSame(0, BulkProductBatch::query()->count());
    }

    public function test_bulk_create_uses_default_name_from_card(): void
    {
        $this->fakeYgoProDeck([
            'SDK-EN009' => [
                'id' => 12345,
                'set_code' => 'SDK-EN009',
                'set_name' => 'Soul of the Duelist',
                'set_rarity' => 'Common',
                'name' => 'Blue-Eyes White Dragon',
                'type' => 'Dragon/Effect',
                'frameType' => 'effect',
                'desc' => '',
                'race' => 'Dragon',
                'attribute' => 'LIGHT',
                'level' => 8,
                'atk' => 3000,
                'def' => 2500,
            ],
        ]);

        $admin = $this->admin();
        $this->referenceData();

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
        $this->assertDatabaseHas('bulk_product_batches', ['status' => BulkProductBatch::STATUS_COMPLETED, 'created_rows' => 1]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $printingsByCode
     */
    private function fakeYgoProDeck(array $printingsByCode): void
    {
        $fakes = [];
        foreach ($printingsByCode as $code => $card) {
            $printing = [
                'id' => $card['id'],
                'set_code' => $card['set_code'],
                'set_name' => $card['set_name'],
                'set_rarity' => $card['set_rarity'],
                'set_rarity_code' => '(C)',
            ];
            $cardData = $card;
            unset($cardData['set_code'], $cardData['set_name'], $cardData['set_rarity']);
            $cardData['card_images'] = [
                ['image_url' => 'https://images.ygoprodeck.com/images/cards/'.$card['id'].'.jpg'],
            ];
            $fakes['https://db.ygoprodeck.com/api/v7/cardsetsinfo.php?setcode='.$code] = Http::response([$printing]);
            $fakes['https://db.ygoprodeck.com/api/v7/cardinfo.php?id='.$card['id']] = Http::response([
                'data' => [$cardData],
            ]);
            $fakes['https://db.ygoprodeck.com/api/v7/cardinfo.php?name='.urlencode($cardData['name'])] = Http::response([
                'data' => [$cardData],
            ]);
        }
        $fakes['https://images.ygoprodeck.com/images/cards/*'] = fn () => Http::response($this->png(), 200, ['Content-Type' => 'image/png']);

        Http::fake($fakes);
    }

    private function referenceData(): void
    {
        Language::query()->create(['code' => 'en', 'name' => 'English', 'is_active' => true, 'sort_order' => 1]);
        CardCondition::query()->create(['name' => 'Near Mint', 'slug' => 'near-mint', 'abbreviation' => 'NM', 'sort_order' => 1]);
    }

    private function png(): string
    {
        $image = imagecreatetruecolor(2, 2);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return (string) $png;
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::ADMIN);

        return $user;
    }
}
