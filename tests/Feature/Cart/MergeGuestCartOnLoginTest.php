<?php

namespace Tests\Feature\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\CartManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MergeGuestCartOnLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_merges_guest_cart_into_new_user_cart_when_user_has_no_cart(): void
    {
        $product = Product::factory()->withStock(5)->create(['price_cents' => 1000]);
        $raw = $this->guestCartWith([[$product, 2]]);
        $guestCart = Cart::query()->whereNull('user_id')->firstOrFail();
        $user = User::factory()->create();

        $response = $this->withCookie('cart_token', $raw)->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseMissing('carts', ['id' => $guestCart->id]);
        $userCart = Cart::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $userCart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price_cents' => 1000,
        ]);
        $response->assertCookieExpired('cart_token');

        $this->actingAs($user->fresh())
            ->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('cart.count', 2));
    }

    public function test_login_merges_sums_and_clamps_into_existing_user_cart(): void
    {
        $clamped = Product::factory()->withStock(4)->create(['price_cents' => 1000]);
        $combined = Product::factory()->withStock(5)->create(['price_cents' => 500]);
        $existingOnly = Product::factory()->withStock(5)->create(['price_cents' => 300]);
        $raw = $this->guestCartWith([[$clamped, 3], [$combined, 2]]);
        $guestCart = Cart::query()->whereNull('user_id')->firstOrFail();

        $user = User::factory()->create();
        $userCart = Cart::forUser($user);
        $userCart->items()->create([
            'product_id' => $clamped->id,
            'quantity' => 2,
            'unit_price_cents' => 900,
        ]);
        $userCart->items()->create([
            'product_id' => $existingOnly->id,
            'quantity' => 1,
            'unit_price_cents' => 300,
        ]);

        $response = $this->withCookie('cart_token', $raw)->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $response->assertCookieExpired('cart_token');
        $response->assertInertiaFlash('toast', [
            'type' => 'warning',
            'message' => 'Some cart items were adjusted to match current availability.',
        ]);

        $this->assertDatabaseMissing('carts', ['id' => $guestCart->id]);
        $this->assertDatabaseHas('carts', ['id' => $userCart->id, 'user_id' => $user->id]);
        $this->assertSame(1, Cart::query()->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $userCart->id,
            'product_id' => $clamped->id,
            'quantity' => 4,
            'unit_price_cents' => 900,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $userCart->id,
            'product_id' => $combined->id,
            'quantity' => 2,
            'unit_price_cents' => 500,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $userCart->id,
            'product_id' => $existingOnly->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user->fresh())
            ->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('cart.count', 7));
    }

    public function test_unavailable_guest_items_are_dropped_and_existing_user_items_preserved(): void
    {
        $keptUserProduct = Product::factory()->withStock(5)->create();
        $archived = Product::factory()->archived()->withStock(5)->create();
        $outOfStock = Product::factory()->withStock(0)->create();
        $trashed = Product::factory()->withStock(5)->create();

        $raw = $this->guestCartWith([[$archived, 1], [$outOfStock, 1], [$trashed, 1]]);
        $trashed->delete();
        $guestCart = Cart::query()->whereNull('user_id')->firstOrFail();

        $user = User::factory()->create();
        $userCart = Cart::forUser($user);
        $userCart->items()->create([
            'product_id' => $keptUserProduct->id,
            'quantity' => 2,
            'unit_price_cents' => $keptUserProduct->price_cents,
        ]);

        $response = $this->withCookie('cart_token', $raw)->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertCookieExpired('cart_token');
        $response->assertInertiaFlash('toast');
        $this->assertDatabaseMissing('carts', ['id' => $guestCart->id]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $userCart->id,
            'product_id' => $keptUserProduct->id,
            'quantity' => 2,
        ]);
        $this->assertSame(1, CartItem::query()->where('cart_id', $userCart->id)->count());
    }

    public function test_login_without_guest_cookie_is_unaffected_and_stale_cookie_is_cleared(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $response->assertCookieMissing('cart_token');
        $this->assertSame(0, Cart::query()->count());
    }

    public function test_stale_guest_token_cookie_is_cleared_without_creating_cart(): void
    {
        $user = User::factory()->create();

        $response = $this->withCookie('cart_token', Str::random(48))->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $response->assertCookieExpired('cart_token');
        $this->assertSame(0, Cart::query()->count());
    }

    public function test_logged_in_user_cart_is_not_exposed_to_other_guest_cookie(): void
    {
        $user = User::factory()->create();
        $userProduct = Product::factory()->withStock(5)->create();
        $guestProduct = Product::factory()->withStock(5)->create();

        $userCart = Cart::forUser($user);
        $userItem = $userCart->items()->create([
            'product_id' => $userProduct->id,
            'quantity' => 2,
            'unit_price_cents' => $userProduct->price_cents,
        ]);

        $raw = Str::random(48);
        $otherGuestCart = Cart::query()->create([
            'user_id' => null,
            'token' => CartManager::hashToken($raw),
            'currency' => 'USD',
        ]);
        $otherGuestCart->items()->create([
            'product_id' => $guestProduct->id,
            'quantity' => 1,
            'unit_price_cents' => $guestProduct->price_cents,
        ]);

        $this->withCookie('cart_token', $raw)
            ->patch(route('cart.items.update', $userItem), ['quantity' => 1])
            ->assertNotFound();

        $this->withCookie('cart_token', $raw)
            ->get(route('cart.show'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('cart.item_count', 1)
                ->where('cart.items.0.product_id', $guestProduct->id));

        $this->actingAs($user)
            ->get(route('cart.show'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('cart.item_count', 2)
                ->where('cart.items.0.product_id', $userProduct->id)
                ->has('cart.items', 1));
    }

    /**
     * @param  list<array{0: Product, 1: int}>  $items
     */
    private function guestCartWith(array $items): string
    {
        $raw = Str::random(CartManager::TOKEN_LENGTH);
        $cart = Cart::query()->create([
            'user_id' => null,
            'token' => CartManager::hashToken($raw),
            'currency' => 'USD',
        ]);

        foreach ($items as [$product, $quantity]) {
            $cart->items()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price_cents' => $product->price_cents,
            ]);
        }

        return $raw;
    }
}
