<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Card;
use App\Models\CardArtwork;
use App\Models\CardCondition;
use App\Models\CardPrinting;
use App\Models\Language;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CardArtworkSelectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_admin_can_stage_all_card_artworks_and_persist_the_chosen_variant(): void
    {
        $admin = $this->admin();
        $references = $this->references();
        $this->fakeProvider();

        $stage = $this->actingAs($admin)->postJson('/admin/products/ygoprodeck/stage', [
            'card_id' => 46986414,
            'provider_set_code' => 'SDK-EN009',
            'local_set_code' => 'SDK-EN009',
            'language_id' => $references['language']->id,
            'edition' => 'unlimited',
        ]);
        $stage->assertOk();
        $staged = $stage->json('data');
        $this->assertCount(3, $staged['artworks']);
        $this->assertNotNull($staged['token']);
        $this->assertSame($staged['artworks'][0]['key'], $staged['selected_artwork_key']);
        $this->assertTrue($staged['artworks'][0]['is_primary']);
        $this->assertFalse($staged['artworks'][1]['is_primary']);

        $chosen = $staged['artworks'][1];

        $this->actingAs($admin)->post('/admin/products', [
            'type' => 'single',
            'name' => 'Dark Magician listing',
            'sku' => 'DM-ARTWORK-1',
            'price' => '12.50',
            'status' => 'draft',
            'is_featured' => false,
            'detail' => [
                'ygoprodeck_token' => $staged['token'],
                'ygoprodeck_artwork_key' => $chosen['key'],
                'condition_id' => $references['condition']->id,
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $product = Product::query()->where('sku', 'DM-ARTWORK-1')->firstOrFail();
        $card = Card::query()->where('ygoprodeck_id', 46986414)->firstOrFail();
        $artworks = $card->artworks()->orderBy('sort_order')->get();
        $this->assertCount(3, $artworks);
        $this->assertSame($chosen['path'], $card->image_path);
        $this->assertSame($chosen['thumb_path'], $card->image_thumb_path);
        $this->assertSame($chosen['source_url'], $card->image_source_url);
        $this->assertTrue($artworks[1]->is_primary);
        $this->assertFalse($artworks[0]->is_primary);
        $this->assertFalse($artworks[2]->is_primary);
        $this->assertSame(1, $card->artworks()->where('is_primary', true)->count());
        Storage::disk('public')->assertExists($chosen['path']);
        Storage::disk('public')->assertExists($chosen['thumb_path']);
        $this->assertSame($product->singleDetail->cardPrinting->card_id, $card->id);
    }

    public function test_staged_artwork_key_must_belong_to_staged_card(): void
    {
        $admin = $this->admin();
        $references = $this->references();
        $this->fakeProvider();

        $stage = $this->actingAs($admin)->postJson('/admin/products/ygoprodeck/stage', [
            'card_id' => 46986414,
            'provider_set_code' => 'SDK-EN009',
            'local_set_code' => 'SDK-EN009',
            'language_id' => $references['language']->id,
            'edition' => 'unlimited',
        ]);
        $staged = $stage->json('data');

        $this->actingAs($admin)->post('/admin/products', [
            'type' => 'single',
            'name' => 'Missing artwork',
            'sku' => 'DM-ARTWORK-MISSING',
            'price' => '12.50',
            'status' => 'draft',
            'is_featured' => false,
            'detail' => [
                'ygoprodeck_token' => $staged['token'],
                'ygoprodeck_artwork_key' => 'art-does-not-exist',
                'condition_id' => $references['condition']->id,
            ],
        ])->assertSessionHasErrors(['detail.ygoprodeck_artwork_key']);

        $this->assertSame(0, Product::query()->where('sku', 'DM-ARTWORK-MISSING')->count());
        $this->assertSame(0, Card::query()->where('ygoprodeck_id', 46986414)->count());
        $this->assertSame(0, CardArtwork::query()->count());
    }

    public function test_exact_name_lookup_failure_falls_back_to_staged_card_images(): void
    {
        $admin = $this->admin();
        $references = $this->references();
        $this->fakeProvider(Http::response(['error' => 'Card not found'], 400));

        $stage = $this->actingAs($admin)->postJson('/admin/products/ygoprodeck/stage', [
            'card_id' => 46986414,
            'provider_set_code' => 'SDK-EN009',
            'local_set_code' => 'SDK-EN009',
            'language_id' => $references['language']->id,
            'edition' => 'unlimited',
        ]);
        $stage->assertOk();
        $staged = $stage->json('data');
        $this->assertCount(1, $staged['artworks']);
        $this->assertNotNull($staged['token']);
    }

    public function test_existing_card_artwork_selection_is_validated_and_applied(): void
    {
        $admin = $this->admin();
        $references = $this->references();
        $card = Card::factory()->create(['name' => 'Artwork Card', 'image_path' => 'cards/old-primary.webp']);
        $printing = CardPrinting::factory()->create(['card_id' => $card->id]);
        $first = CardArtwork::query()->create([
            'card_id' => $card->id,
            'provider_artwork_id' => 111,
            'source_url' => 'https://images.ygoprodeck.com/images/cards/111.jpg',
            'path' => 'cards/first.webp',
            'thumb_path' => 'cards/first-thumb.webp',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $second = CardArtwork::query()->create([
            'card_id' => $card->id,
            'provider_artwork_id' => 222,
            'source_url' => 'https://images.ygoprodeck.com/images/cards/222.jpg',
            'path' => 'cards/second.webp',
            'thumb_path' => 'cards/second-thumb.webp',
            'is_primary' => false,
            'sort_order' => 1,
        ]);
        $otherCard = Card::factory()->create(['name' => 'Other Card']);
        $foreign = CardArtwork::query()->create([
            'card_id' => $otherCard->id,
            'provider_artwork_id' => 333,
            'source_url' => 'https://images.ygoprodeck.com/images/cards/333.jpg',
            'path' => 'cards/foreign.webp',
            'thumb_path' => null,
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $create = $this->actingAs($admin)->post('/admin/products', [
            'type' => 'single',
            'name' => 'Artwork listing',
            'sku' => 'ARTWORK-CREATE',
            'price' => '10.00',
            'status' => 'draft',
            'is_featured' => false,
            'detail' => [
                'card_printing_id' => $printing->id,
                'card_artwork_id' => $second->id,
                'condition_id' => $references['condition']->id,
            ],
        ]);
        $create->assertSessionHasNoErrors();
        $card = $card->fresh();
        $this->assertSame('cards/second.webp', $card->image_path);
        $this->assertSame('cards/second-thumb.webp', $card->image_thumb_path);
        $this->assertSame('https://images.ygoprodeck.com/images/cards/222.jpg', $card->image_source_url);
        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);

        $product = Product::query()->where('sku', 'ARTWORK-CREATE')->firstOrFail();
        $update = $this->actingAs($admin)->put('/admin/products/'.$product->ulid, [
            'type' => 'single',
            'name' => 'Artwork listing',
            'sku' => 'ARTWORK-CREATE',
            'slug' => $product->slug,
            'price' => '10.00',
            'status' => 'draft',
            'is_featured' => false,
            'detail' => [
                'card_printing_id' => $printing->id,
                'card_artwork_id' => $first->id,
                'condition_id' => $references['condition']->id,
            ],
        ]);
        $update->assertSessionHasNoErrors();
        $card = $card->fresh();
        $this->assertSame('cards/first.webp', $card->image_path);
        $this->assertTrue($first->fresh()->is_primary);
        $this->assertFalse($second->fresh()->is_primary);

        $rejected = $this->actingAs($admin)->put('/admin/products/'.$product->ulid, [
            'type' => 'single',
            'name' => 'Artwork listing',
            'sku' => 'ARTWORK-CREATE',
            'slug' => $product->slug,
            'price' => '10.00',
            'status' => 'draft',
            'is_featured' => false,
            'detail' => [
                'card_printing_id' => $printing->id,
                'card_artwork_id' => $foreign->id,
                'condition_id' => $references['condition']->id,
            ],
        ]);
        $rejected->assertSessionHasErrors(['detail.card_artwork_id']);
        $this->assertSame('cards/first.webp', $card->fresh()->image_path);
    }

    public function test_product_owner_cannot_change_card_artwork_or_staged_artwork_selection(): void
    {
        $admin = $this->admin();
        $references = $this->references();
        $card = Card::factory()->create(['name' => 'Owner Card']);
        $printing = CardPrinting::factory()->create(['card_id' => $card->id]);
        $artwork = CardArtwork::query()->create([
            'card_id' => $card->id,
            'provider_artwork_id' => 111,
            'source_url' => 'https://images.ygoprodeck.com/images/cards/111.jpg',
            'path' => 'cards/owner.webp',
            'thumb_path' => null,
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $owner = User::factory()->create();
        $owner->assignRole(Role::PRODUCT_OWNER);

        $response = $this->actingAs($owner)->post('/admin/products', [
            'type' => 'single',
            'name' => 'Owner listing',
            'sku' => 'ARTWORK-OWNER',
            'price' => '10.00',
            'status' => 'draft',
            'is_featured' => false,
            'detail' => [
                'card_printing_id' => $printing->id,
                'card_artwork_id' => $artwork->id,
                'ygoprodeck_artwork_key' => 'art-owner',
                'condition_id' => $references['condition']->id,
            ],
        ]);
        $response->assertSessionHasErrors(['detail']);
        $this->assertSame(0, Product::query()->where('sku', 'ARTWORK-OWNER')->count());
        $this->assertTrue($artwork->fresh()->is_primary);
    }

    public function test_manual_card_image_upload_records_primary_card_artwork(): void
    {
        $admin = $this->admin();
        $references = $this->references();
        $card = Card::factory()->create(['name' => 'Manual Card', 'image_path' => 'cards/manual-old.webp']);
        $printing = CardPrinting::factory()->create(['card_id' => $card->id]);
        $existing = CardArtwork::query()->create([
            'card_id' => $card->id,
            'provider_artwork_id' => 111,
            'source_url' => 'https://images.ygoprodeck.com/images/cards/111.jpg',
            'path' => 'cards/existing.webp',
            'thumb_path' => null,
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $this->actingAs($admin)->post('/admin/products', [
            'type' => 'single',
            'name' => 'Manual listing',
            'sku' => 'ARTWORK-MANUAL',
            'price' => '10.00',
            'status' => 'draft',
            'is_featured' => false,
            'card_image' => UploadedFile::fake()->image('manual-card.jpg', 20, 20),
            'detail' => [
                'card_printing_id' => $printing->id,
                'condition_id' => $references['condition']->id,
            ],
        ])->assertSessionHasNoErrors();

        $card = $card->fresh();
        $manual = $card->artworks()->where('provider_artwork_id', null)->orderByDesc('id')->firstOrFail();
        $this->assertTrue($manual->is_primary);
        $this->assertNull($manual->source_url);
        $this->assertNotNull($manual->path);
        $this->assertNotNull($manual->thumb_path);
        $this->assertSame($manual->path, $card->image_path);
        $this->assertSame($manual->thumb_path, $card->image_thumb_path);
        $this->assertNull($card->image_source_url);
        $this->assertFalse($existing->fresh()->is_primary);
        Storage::disk('public')->assertExists($manual->path);
    }

    public function test_storefront_product_gallery_orders_product_images_before_card_artworks(): void
    {
        $references = $this->references();
        $card = Card::factory()->create(['name' => 'Gallery Card']);
        $printing = CardPrinting::factory()->create(['card_id' => $card->id]);
        $product = Product::factory()->single()->create(['name' => 'Gallery listing', 'stock_quantity' => 1]);
        $product->singleDetail()->update(['card_printing_id' => $printing->id, 'condition_id' => $references['condition']->id]);
        $productPrimaryImage = $product->images()->create(['path' => 'products/primary.webp', 'thumb_path' => 'products/primary-thumb.webp', 'alt' => 'Primary product image', 'sort_order' => 1, 'is_primary' => true]);
        $productSecondImage = $product->images()->create(['path' => 'products/second.webp', 'thumb_path' => null, 'alt' => 'Second product image', 'sort_order' => 2, 'is_primary' => false]);
        $cardPrimary = CardArtwork::query()->create(['card_id' => $card->id, 'provider_artwork_id' => 2, 'source_url' => 'https://images.ygoprodeck.com/images/cards/2.jpg', 'path' => 'cards/card-primary.webp', 'thumb_path' => null, 'is_primary' => true, 'sort_order' => 0]);
        $cardSecond = CardArtwork::query()->create(['card_id' => $card->id, 'provider_artwork_id' => 1, 'source_url' => 'https://images.ygoprodeck.com/images/cards/1.jpg', 'path' => 'cards/card-second.webp', 'thumb_path' => null, 'is_primary' => false, 'sort_order' => 1]);

        $this->get('/products/'.$product->ulid)->assertOk()->assertInertia(function (Assert $page) use ($productPrimaryImage, $productSecondImage, $cardPrimary, $cardSecond): void {
            $page->component('storefront/products/show');
            $page->where('product.artworks.0.key', 'image-'.$productPrimaryImage->id);
            $page->where('product.artworks.1.key', 'image-'.$productSecondImage->id);
            $page->where('product.artworks.2.key', 'artwork-'.$cardPrimary->id);
            $page->where('product.artworks.3.key', 'artwork-'.$cardSecond->id);
            $page->where('product.artworks.0.is_primary', true);
            $page->where('product.artworks.1.is_primary', false);
            $page->where('product.artworks.2.is_primary', false);
            $page->where('product.artworks.3.is_primary', false);
            $page->where('product.artworks.0.path', 'products/primary.webp');
            $page->where('product.artworks.2.path', 'cards/card-primary.webp');
        });
    }

    public function test_storefront_card_gallery_falls_back_to_legacy_image_when_no_artworks(): void
    {
        $card = Card::factory()->create(['name' => 'Legacy Card', 'image_path' => 'cards/legacy.webp', 'image_thumb_path' => 'cards/legacy-thumb.webp']);

        $this->get('/cards/'.$card->slug)->assertOk()->assertInertia(function (Assert $page) use ($card): void {
            $page->component('storefront/cards/show');
            $page->where('card.artworks.0.key', 'legacy-card-'.$card->id);
            $page->where('card.artworks.0.path', 'cards/legacy.webp');
            $page->where('card.artworks.0.thumb_path', 'cards/legacy-thumb.webp');
            $page->where('card.artworks.0.alt', 'Legacy Card');
            $page->where('card.artworks.0.is_primary', true);
        });
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::ADMIN);

        return $user;
    }

    /** @return array{language: Language, condition: CardCondition} */
    private function references(): array
    {
        return [
            'language' => Language::query()->create([
                'code' => 'en',
                'name' => 'English',
                'is_active' => true,
                'sort_order' => 1,
            ]),
            'condition' => CardCondition::query()->create([
                'name' => 'Near Mint',
                'slug' => 'near-mint',
                'abbreviation' => 'NM',
                'sort_order' => 1,
            ]),
        ];
    }

    /**
     * @param  Response|null  $nameResponse
     */
    private function fakeProvider(?object $nameResponse = null): void
    {
        $full = $this->providerCard();
        $base = $full;
        $base['card_images'] = [$full['card_images'][0]];

        Http::fake(function ($request, $options) use ($full, $base, $nameResponse) {
            $url = $request->url();

            if (str_contains($url, 'cardinfo.php?id='.$base['id'])) {
                return Http::response(['data' => [$base]]);
            }

            if (str_contains($url, 'cardinfo.php') && str_contains($url, 'name=')) {
                return $nameResponse ?? Http::response(['data' => [$full]]);
            }

            if (str_contains($url, 'cardsets.php')) {
                return Http::response(['data' => [[
                    'set_code' => 'SDK-EN009',
                    'set_name' => 'Spell of the Duelist Set',
                    'set_rarity' => 'Common',
                    'set_rarity_code' => '(C)',
                ]]]);
            }

            if (str_contains($url, 'images.ygoprodeck.com/images/cards/')) {
                return Http::response($this->png(), 200, ['Content-Type' => 'image/png']);
            }

            return Http::response('', 404);
        });
    }

    /** @return array<string, mixed> */
    private function providerCard(): array
    {
        return [
            'id' => 46986414,
            'name' => 'Dark Magician',
            'type' => 'Spellcaster/Effect',
            'frameType' => 'effect',
            'desc' => 'A powerful spellcaster monster.',
            'race' => 'Spellcaster',
            'attribute' => 'DARK',
            'level' => 7,
            'atk' => 2500,
            'def' => 2100,
            'card_sets' => [
                [
                    'set_code' => 'SDK-EN009',
                    'set_name' => 'Spell of the Duelist Set',
                    'set_rarity' => 'Common',
                    'set_rarity_code' => '(C)',
                ],
            ],
            'card_images' => [
                ['id' => 46986414, 'image_url' => 'https://images.ygoprodeck.com/images/cards/46986414.jpg'],
                ['id' => 46986415, 'image_url' => 'https://images.ygoprodeck.com/images/cards/46986415.jpg'],
                ['id' => 46986416, 'image_url' => 'https://images.ygoprodeck.com/images/cards/46986416.jpg'],
            ],
        ];
    }

    private function png(): string
    {
        $image = imagecreatetruecolor(2, 2);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return $png;
    }
}
