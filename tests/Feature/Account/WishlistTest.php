<?php

namespace Tests\Feature\Account;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_and_nothing_is_created(): void
    {
        $product = Product::factory()->withStock(5)->create();

        $this->get('/account/wishlist')->assertRedirect(route('login'));
        $this->post('/account/wishlist/'.$product->ulid)->assertRedirect(route('login'));
        $this->delete('/account/wishlist/'.$product->ulid)->assertRedirect(route('login'));

        $this->assertSame(0, Wishlist::query()->count());
        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_unverified_user_is_redirected_to_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/account/wishlist')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_verified_user_can_add_idempotently_and_remove_wishlist_items(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock(5)->create();

        $this->actingAs($user)
            ->post('/account/wishlist/'.$product->ulid)
            ->assertRedirect();
        $this->assertDatabaseHas('wishlist_items', ['product_id' => $product->id]);
        $this->assertSame(1, Wishlist::query()->where('user_id', $user->id)->count());

        $this->actingAs($user)
            ->post('/account/wishlist/'.$product->ulid)
            ->assertRedirect();
        $this->assertSame(1, WishlistItem::query()->count());

        $this->actingAs($user)
            ->delete('/account/wishlist/'.$product->ulid)
            ->assertRedirect();
        $this->assertSame(0, WishlistItem::query()->count());

        $this->actingAs($user)
            ->delete('/account/wishlist/'.$product->ulid)
            ->assertRedirect();
        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_draft_archived_and_trashed_products_cannot_be_added(): void
    {
        $user = User::factory()->create();
        $draft = Product::factory()->draft()->create();
        $archived = Product::factory()->archived()->create();
        $trashed = Product::factory()->create();
        $trashed->delete();

        $this->actingAs($user)->post('/account/wishlist/'.$draft->ulid)->assertNotFound();
        $this->actingAs($user)->post('/account/wishlist/'.$archived->ulid)->assertNotFound();
        $this->actingAs($user)->post('/account/wishlist/'.$trashed->ulid)->assertNotFound();

        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_wishlist_index_lists_items_and_marks_archived_and_out_of_stock_as_unavailable(): void
    {
        $user = User::factory()->create();
        $active = Product::factory()->single()->withStock(5)->create(['name' => 'Active card']);
        $archived = Product::factory()->single()->withStock(5)->create(['name' => 'Archived card']);
        $outOfStock = Product::factory()->single()->withStock(0)->create(['name' => 'Sold out card']);

        $wishlist = Wishlist::factory()->create(['user_id' => $user->id]);
        WishlistItem::factory()->create(['wishlist_id' => $wishlist->id, 'product_id' => $active->id]);
        WishlistItem::factory()->create(['wishlist_id' => $wishlist->id, 'product_id' => $archived->id]);
        WishlistItem::factory()->create(['wishlist_id' => $wishlist->id, 'product_id' => $outOfStock->id]);
        $archived->update(['status' => ProductStatus::Archived]);

        $this->actingAs($user)
            ->get('/account/wishlist')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('account/wishlist')
                ->where('title', 'Wishlist')
                ->where('wishlist_count', 3)
                ->has('items', 3)
                ->where('items.0.product_id', $active->id)
                ->where('items.0.available', true)
                ->where('items.0.can_add_to_cart', true)
                ->where('items.1.product_id', $archived->id)
                ->where('items.1.availability', 'unavailable')
                ->where('items.1.available', false)
                ->where('items.1.unavailable', true)
                ->where('items.1.can_add_to_cart', false)
                ->where('items.2.product_id', $outOfStock->id)
                ->where('items.2.availability', 'out_of_stock')
                ->where('items.2.can_add_to_cart', false));

        $this->actingAs($user)
            ->delete('/account/wishlist/'.$archived->ulid)
            ->assertRedirect();
        $this->assertDatabaseMissing('wishlist_items', ['wishlist_id' => $wishlist->id, 'product_id' => $archived->id]);
    }

    public function test_product_detail_passes_wishlisted_flag_for_guest_and_authenticated_user(): void
    {
        $product = Product::factory()->single()->withStock(5)->create();

        $this->get('/products/'.$product->ulid)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('storefront/products/show')
                ->where('wishlisted', false));

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get('/products/'.$product->ulid)
            ->assertInertia(fn (Assert $page) => $page->where('wishlisted', false));

        $this->actingAs($user)->post('/account/wishlist/'.$product->ulid)->assertRedirect();

        $this->actingAs($user)
            ->get('/products/'.$product->ulid)
            ->assertInertia(fn (Assert $page) => $page->where('wishlisted', true));
    }

    public function test_wishlist_is_per_user_and_does_not_leak_other_users_items(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $product = Product::factory()->withStock(5)->create();

        $this->actingAs($first)->post('/account/wishlist/'.$product->ulid);
        $this->actingAs($second)
            ->get('/account/wishlist')
            ->assertInertia(fn (Assert $page) => $page
                ->where('wishlist_count', 0)
                ->has('items', 0));
    }
}
