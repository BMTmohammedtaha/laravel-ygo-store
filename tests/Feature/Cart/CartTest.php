<?php

namespace Tests\Feature\Cart;

use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\CartManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_add_creates_cart_and_sets_secure_http_only_cookie(): void
    {
        $product = Product::factory()->withStock(5)->create(['price_cents' => 1299]);

        $response = $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response->assertRedirect();
        $response->assertInertiaFlash('toast');
        $raw = $this->rawToken($response);
        $this->assertSame(CartManager::TOKEN_LENGTH, strlen($raw));

        $cart = Cart::query()->firstOrFail();
        $this->assertNull($cart->user_id);
        $this->assertSame(hash('sha256', $raw), $cart->token);
        $this->assertSame('DZD', $cart->currency);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price_cents' => 1299,
        ]);

        $cookie = $response->getCookie('cart_token', false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertSame('/', $cookie->getPath());
        $this->assertGreaterThan(now()->addDays(29)->getTimestamp(), $cookie->getExpiresTime());
    }

    public function test_guest_add_sums_existing_quantity_and_reuses_cart(): void
    {
        $product = Product::factory()->withStock(5)->create(['price_cents' => 1000]);

        $first = $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
        $raw = $this->rawToken($first);

        $this->withCookie('cart_token', $raw)
            ->post(route('cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertRedirect();

        $this->assertSame(1, Cart::query()->count());
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'quantity' => 3,
            'unit_price_cents' => 1000,
        ]);
    }

    public function test_guest_carts_are_isolated_and_cross_cart_items_return_404(): void
    {
        $firstProduct = Product::factory()->withStock(5)->create();
        $secondProduct = Product::factory()->withStock(5)->create();

        $firstResponse = $this->post(route('cart.items.store'), [
            'product_id' => $firstProduct->id,
            'quantity' => 1,
        ]);
        $firstToken = $this->rawToken($firstResponse);
        $firstCart = Cart::query()->orderBy('id')->firstOrFail();
        $firstItem = $firstCart->items()->firstOrFail();

        $secondResponse = $this->withCookie('cart_token', '')
            ->post(route('cart.items.store'), [
                'product_id' => $secondProduct->id,
                'quantity' => 1,
            ]);
        $secondToken = $this->rawToken($secondResponse);
        $this->assertNotSame($firstToken, $secondToken);
        $this->assertSame(2, Cart::query()->count());

        $this->withCookie('cart_token', $secondToken)
            ->patch(route('cart.items.update', $firstItem), ['quantity' => 2])
            ->assertNotFound();
        $this->withCookie('cart_token', $secondToken)
            ->delete(route('cart.items.destroy', $firstItem))
            ->assertNotFound();

        $this->assertDatabaseHas('cart_items', ['id' => $firstItem->id, 'quantity' => 1]);
        $this->assertSame(1, $firstCart->items()->count());
    }

    public function test_product_and_catalog_and_empty_cart_get_do_not_create_cart(): void
    {
        $product = Product::factory()->withStock(5)->create();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('storefront/products/show')
                ->where('cart.count', 0));
        $this->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('cart.count', 0));
        $this->get(route('cart.show'))
            ->assertOk()
            ->assertCookieMissing('cart_token')
            ->assertInertia(fn (Assert $page) => $page
                ->component('cart/show')
                ->where('cart.item_count', 0)
                ->where('cart.subtotal_cents', 0)
                ->where('cart.currency', 'DZD'));

        $this->assertSame(0, Cart::query()->count());
        $this->assertSame(0, CartItem::query()->count());
    }

    public function test_authenticated_user_cart_is_persistent_and_independent_of_guests(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock(5)->create();

        $this->actingAs($user)
            ->post(route('cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertRedirect();

        $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user)
            ->post(route('cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])
            ->assertRedirect();

        $this->assertSame(1, Cart::query()->count());
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('cart.item_count', 3)
                ->where('cart.count', 3));
    }

    public function test_add_validation_rejects_stock_status_and_quantity_errors(): void
    {
        $product = Product::factory()->withStock(2)->create();

        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 3,
        ])->assertSessionHasErrors(['quantity' => 'Only 2 available.']);

        $this->assertSame(0, CartItem::query()->count());

        $outOfStock = Product::factory()->withStock(0)->create();
        $this->post(route('cart.items.store'), [
            'product_id' => $outOfStock->id,
            'quantity' => 1,
        ])->assertSessionHasErrors('product_id');

        $draft = Product::factory()->draft()->create();
        $this->post(route('cart.items.store'), [
            'product_id' => $draft->id,
            'quantity' => 1,
        ])->assertSessionHasErrors('product_id');

        $archived = Product::factory()->archived()->create();
        $this->post(route('cart.items.store'), [
            'product_id' => $archived->id,
            'quantity' => 1,
        ])->assertSessionHasErrors('product_id');

        $trashed = Product::factory()->withStock(3)->create();
        $trashed->delete();
        $this->post(route('cart.items.store'), [
            'product_id' => $trashed->id,
            'quantity' => 1,
        ])->assertSessionHasErrors('product_id');

        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 0,
        ])->assertSessionHasErrors('quantity');
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 'invalid',
        ])->assertSessionHasErrors('quantity');
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
        ])->assertSessionHasErrors('quantity');
        $this->post(route('cart.items.store'), [
            'product_id' => 999999,
            'quantity' => 1,
        ])->assertSessionHasErrors('product_id');

        $this->assertSame(0, CartItem::query()->count());

        $user = User::factory()->create();
        $this->actingAs($user)
            ->post(route('cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertRedirect();
        $this->actingAs($user)
            ->post(route('cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors(['quantity' => 'Only 2 available.']);
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_update_remove_and_clear_cart(): void
    {
        $user = User::factory()->create();
        $first = Product::factory()->withStock(5)->create();
        $second = Product::factory()->withStock(5)->create();

        $this->actingAs($user)->post(route('cart.items.store'), ['product_id' => $first->id, 'quantity' => 1]);
        $this->actingAs($user)->post(route('cart.items.store'), ['product_id' => $second->id, 'quantity' => 1]);

        $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();
        $firstItem = $cart->items()->where('product_id', $first->id)->firstOrFail();
        $secondItem = $cart->items()->where('product_id', $second->id)->firstOrFail();

        $this->actingAs($user)
            ->patch(route('cart.items.update', $firstItem), ['quantity' => 4])
            ->assertRedirect();
        $this->assertDatabaseHas('cart_items', ['id' => $firstItem->id, 'quantity' => 4]);

        $this->actingAs($user)
            ->patch(route('cart.items.update', $firstItem), ['quantity' => 6])
            ->assertSessionHasErrors(['quantity' => 'Only 5 available.']);
        $this->actingAs($user)
            ->patch(route('cart.items.update', $firstItem), ['quantity' => 0])
            ->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('cart_items', ['id' => $firstItem->id, 'quantity' => 4]);

        $this->actingAs($user)
            ->delete(route('cart.items.destroy', $firstItem))
            ->assertRedirect();
        $this->assertDatabaseMissing('cart_items', ['id' => $firstItem->id]);

        $this->actingAs($user)
            ->delete(route('cart.destroy'))
            ->assertRedirect();
        $this->assertDatabaseMissing('cart_items', ['id' => $secondItem->id]);
        $this->assertDatabaseHas('carts', ['id' => $cart->id]);
    }

    public function test_inactive_product_in_cart_is_flagged_and_must_be_removed(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock(5)->create(['price_cents' => 1500]);

        $this->actingAs($user)->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $product->update(['status' => ProductStatus::Archived]);

        $this->actingAs($user)
            ->get(route('cart.show'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('cart.items.0.availability', 'unavailable')
                ->where('cart.has_blocking_issues', true)
                ->where('cart.items.0.line_total_cents', 3000));

        $item = CartItem::query()->firstOrFail();

        $this->actingAs($user)
            ->patch(route('cart.items.update', $item), ['quantity' => 1])
            ->assertSessionHasErrors('quantity');

        $this->actingAs($user)
            ->delete(route('cart.items.destroy', $item))
            ->assertRedirect();
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_cart_rejects_more_than_maximum_distinct_lines(): void
    {
        $user = User::factory()->create();
        $products = Product::factory()->count(101)->create();
        $cart = Cart::forUser($user);

        foreach ($products->take(100) as $product) {
            CartItem::factory()->create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price_cents' => $product->price_cents,
            ]);
        }

        $this->actingAs($user)
            ->post(route('cart.items.store'), [
                'product_id' => $products->last()->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('product_id');

        $this->assertSame(100, $cart->items()->count());
    }

    public function test_invalid_stale_cookie_creates_fresh_cart_on_next_add(): void
    {
        $product = Product::factory()->withStock(5)->create();

        $response = $this->withCookie('cart_token', Str::random(48))
            ->post(route('cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ]);

        $response->assertRedirect();
        $newToken = $this->rawToken($response);
        $this->assertDatabaseHas('carts', ['token' => hash('sha256', $newToken)]);
        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'quantity' => 1]);
    }

    private function rawToken(TestResponse $response): string
    {
        $cookie = $response->getCookie('cart_token');
        $this->assertNotNull($cookie);

        return (string) $cookie->getValue();
    }
}
