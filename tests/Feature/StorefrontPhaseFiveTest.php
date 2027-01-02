<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Banner;
use App\Models\Card;
use App\Models\CardCondition;
use App\Models\CardPrinting;
use App\Models\CardSet;
use App\Models\ContactMessage;
use App\Models\HomepageSection;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductSingleDetail;
use App\Notifications\ContactMessageReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StorefrontPhaseFiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_uses_active_scheduled_banners_and_real_catalog_sections(): void
    {
        $product = Product::factory()->create(['is_featured' => true]);
        Banner::query()->create(['title' => 'Current banner', 'image_path' => 'banner.webp', 'placement' => 'home_hero', 'is_active' => true]);
        Banner::query()->create(['title' => 'Future banner', 'image_path' => 'future.webp', 'placement' => 'home_hero', 'is_active' => true, 'starts_at' => now()->addDay()]);
        HomepageSection::query()->create(['type' => 'featured_products', 'title' => 'Featured for real', 'is_active' => true, 'sort_order' => 0]);
        $card = Card::factory()->create(['name' => 'Popular card']);
        $printing = CardPrinting::factory()->create(['card_id' => $card->id]);
        $single = Product::factory()->create(['type' => ProductType::Single, 'stock_quantity' => 2]);
        ProductSingleDetail::query()->create([
            'product_id' => $single->id,
            'card_printing_id' => $printing->id,
            'condition_id' => CardCondition::factory()->create()->id,
        ]);
        HomepageSection::query()->create(['type' => 'popular_cards', 'title' => 'Popular cards', 'is_active' => true, 'sort_order' => 1]);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('storefront/home')
            ->has('banners', 1)
            ->where('banners.0.title', 'Current banner')
            ->where('sections.0.items.0.id', $product->id)
            ->where('sections.1.items.0.id', $card->id));
    }

    public function test_catalog_filters_products_and_excludes_non_active_rows(): void
    {
        $inStock = Product::factory()->create(['name' => 'Blue Dragon', 'stock_quantity' => 3]);
        Product::factory()->create(['name' => 'Blue Archive', 'status' => ProductStatus::Draft]);
        Product::factory()->create(['name' => 'Red Dragon']);

        $this->get('/products?q=blue&availability=in_stock')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('storefront/products/index')
            ->where('products.total', 1)
            ->where('products.data.0.id', $inStock->id));
    }

    public function test_single_catalog_cards_use_product_image_instead_of_card_image(): void
    {
        $card = Card::factory()->create(['name' => 'Artwork Card', 'image_path' => 'cards/artwork.webp']);
        $printing = CardPrinting::factory()->create(['card_id' => $card->id]);
        $product = Product::factory()->create(['name' => $card->name]);
        ProductSingleDetail::query()->create([
            'product_id' => $product->id,
            'card_printing_id' => $printing->id,
            'condition_id' => CardCondition::factory()->create()->id,
        ]);
        $product->images()->create([
            'path' => 'products/listing.webp',
            'thumb_path' => 'products/listing-thumb.webp',
            'alt' => 'Listing artwork',
            'sort_order' => 0,
            'is_primary' => true,
        ]);

        $this->get('/singles')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('storefront/products/index')
            ->where('products.data.0.image_path', 'products/listing.webp')
            ->where('products.data.0.image_alt', 'Listing artwork'));
    }

    public function test_public_product_detail_hides_non_active_products_and_shows_active_items(): void
    {
        $product = Product::factory()->create(['name' => 'Available card']);
        $draft = Product::factory()->draft()->create();

        $this->get('/products/'.$product->ulid)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('storefront/products/show')->where('product.name', 'Available card'));
        $this->get('/products/'.$draft->ulid)->assertNotFound();
    }

    public function test_card_detail_lists_active_single_listings(): void
    {
        $card = Card::factory()->create(['name' => 'Test Magician']);
        $printing = CardPrinting::factory()->create(['card_id' => $card->id]);
        $product = Product::factory()->create(['name' => 'Test Magician single']);
        ProductSingleDetail::query()->create(['product_id' => $product->id, 'card_printing_id' => $printing->id, 'condition_id' => CardCondition::factory()->create()->id]);

        $this->get('/cards/'.$card->slug)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('storefront/cards/show')
            ->where('card.name', 'Test Magician')
            ->where('listings.data.0.ulid', $product->ulid));
    }

    public function test_single_product_detail_includes_card_and_set_artwork_metadata(): void
    {
        $card = Card::factory()->create(['name' => 'Illustrated Dragon', 'image_path' => 'cards/dragon.webp']);
        $set = CardSet::factory()->create(['name' => 'Illustration Set', 'image_path' => 'sets/illustration.webp']);
        $printing = CardPrinting::factory()->create(['card_id' => $card->id, 'card_set_id' => $set->id]);
        $product = Product::factory()->create();
        ProductSingleDetail::query()->create([
            'product_id' => $product->id,
            'card_printing_id' => $printing->id,
            'condition_id' => CardCondition::factory()->create()->id,
        ]);

        $this->get('/products/'.$product->ulid)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('detail.card.name', 'Illustrated Dragon')
            ->where('detail.card.image_path', 'cards/dragon.webp')
            ->where('detail.set.name', 'Illustration Set')
            ->where('detail.set.image_path', 'sets/illustration.webp'));
    }

    public function test_global_search_matches_card_printing_identifiers_and_suggestions_are_limited(): void
    {
        $card = Card::factory()->create(['name' => 'Searchable Spell']);
        CardPrinting::factory()->create(['card_id' => $card->id, 'set_code' => 'QWER-EN007', 'card_number' => '007']);

        $this->get('/search?q=QWER-EN007')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('storefront/search')->where('cards.data.0.name', 'Searchable Spell'));
        $this->getJson('/search/suggestions?q=search')->assertOk()->assertJsonPath('suggestions.0.type', 'card');
    }

    public function test_public_catalog_pages_and_search_groups_are_paginated_independently(): void
    {
        CardSet::factory()->count(25)->create();
        Card::factory()->count(14)->create(['name' => 'Pagination Dragon']);
        Product::factory()->count(14)->create(['name' => 'Pagination Dragon']);

        $this->get('/card-sets')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('storefront/card-sets/index')->where('sets.total', 25)->has('sets.data', 24));
        $this->get('/search?q=Pagination')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('storefront/search')->where('products.total', 14)->has('products.data', 12)
            ->where('cards.total', 14)->has('cards.data', 12)->where('sets.total', 0));
        $this->get('/search?q=Pagination&products_page=2')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('products.current_page', 2)->where('cards.current_page', 1));
    }

    public function test_card_detail_listings_and_printings_have_separate_page_parameters(): void
    {
        $card = Card::factory()->create();
        foreach (CardPrinting::factory()->count(13)->create(['card_id' => $card->id]) as $printing) {
            $product = Product::factory()->create();
            ProductSingleDetail::query()->create([
                'product_id' => $product->id,
                'card_printing_id' => $printing->id,
                'condition_id' => CardCondition::factory()->create()->id,
            ]);
        }

        $this->get('/cards/'.$card->slug.'?listings_page=2')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('listings.current_page', 2)->has('listings.data', 1)->where('printings.current_page', 1));
        $this->get('/cards/'.$card->slug.'?printings_page=2')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('printings.current_page', 2)->has('printings.data', 1)->where('listings.current_page', 1));
    }

    public function test_published_static_page_is_markdown_rendered_and_contact_is_persisted_and_notified(): void
    {
        Page::query()->create(['slug' => 'shipping-policy', 'title' => 'Shipping', 'body' => "## Delivery\n\n**Tracked shipping**", 'is_published' => true, 'published_at' => now()]);
        $this->get('/shipping-policy')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('storefront/page')->where('page.title', 'Shipping')->where('page.html', fn (string $html): bool => str_contains($html, '<strong>Tracked shipping</strong>')));
        Page::query()->create(['slug' => 'secret', 'title' => 'Secret', 'body' => 'Hidden', 'is_published' => false]);
        $this->get('/pages/secret')->assertNotFound();

        Notification::fake();
        $this->post('/contact', ['name' => 'Duelist', 'email' => 'duelist@example.com', 'subject' => 'Card question', 'message' => 'Can you help?', 'website' => ''])
            ->assertSessionHas('success');
        $message = ContactMessage::query()->firstOrFail();
        $this->assertSame('new', $message->status->value);
        Notification::assertSentOnDemand(ContactMessageReceived::class);

        $this->post('/contact', ['name' => 'Bot', 'email' => 'bot@example.com', 'subject' => 'Spam', 'message' => 'Ignore', 'website' => 'filled'])
            ->assertSessionHas('success');
        $this->assertSame(1, ContactMessage::query()->count());
    }
}
