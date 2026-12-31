<?php

namespace Tests\Feature\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PruneCartsTest extends TestCase
{
    use RefreshDatabase;

    public function test_prune_deletes_stale_guest_carts_and_cascades_items(): void
    {
        $product = Product::factory()->withStock(5)->create();
        $staleGuest = Cart::factory()->create(['user_id' => null, 'token' => hash('sha256', 'stale')]);
        CartItem::factory()->create(['cart_id' => $staleGuest->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->ageCart($staleGuest, 31);

        $recentGuest = Cart::factory()->create(['user_id' => null, 'token' => hash('sha256', 'recent')]);
        CartItem::factory()->create(['cart_id' => $recentGuest->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->ageCart($recentGuest, 5);

        $this->artisan('carts:prune')
            ->expectsOutputToContain('Pruned 1 guest cart(s) and 0 empty cart(s).')
            ->assertSuccessful();

        $this->assertDatabaseMissing('carts', ['id' => $staleGuest->id]);
        $this->assertDatabaseMissing('cart_items', ['cart_id' => $staleGuest->id]);
        $this->assertDatabaseHas('carts', ['id' => $recentGuest->id]);
        $this->assertDatabaseHas('cart_items', ['cart_id' => $recentGuest->id]);
    }

    public function test_prune_deletes_empty_carts_but_keeps_carts_with_items(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock(5)->create();

        $oldEmptyGuest = Cart::factory()->create(['user_id' => null, 'token' => hash('sha256', 'old-empty')]);
        $this->ageCart($oldEmptyGuest, 8);

        $oldEmptyUser = Cart::factory()->create(['user_id' => $user->id, 'token' => null]);
        $this->ageCart($oldEmptyUser, 8);

        $oldUserWithItem = Cart::factory()->create(['user_id' => User::factory()->create()->id, 'token' => null]);
        CartItem::factory()->create(['cart_id' => $oldUserWithItem->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->ageCart($oldUserWithItem, 60);

        $oldGuestWithItem = Cart::factory()->create(['user_id' => null, 'token' => hash('sha256', 'old-guest-item')]);
        CartItem::factory()->create(['cart_id' => $oldGuestWithItem->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->ageCart($oldGuestWithItem, 60);

        $recentEmpty = Cart::factory()->create(['user_id' => null, 'token' => hash('sha256', 'recent-empty')]);
        $this->ageCart($recentEmpty, 2);

        $this->artisan('carts:prune')
            ->expectsOutputToContain('Pruned 1 guest cart(s) and 2 empty cart(s).')
            ->assertSuccessful();

        $this->assertDatabaseMissing('carts', ['id' => $oldEmptyGuest->id]);
        $this->assertDatabaseMissing('carts', ['id' => $oldEmptyUser->id]);
        $this->assertDatabaseMissing('carts', ['id' => $oldGuestWithItem->id]);
        $this->assertDatabaseHas('carts', ['id' => $oldUserWithItem->id]);
        $this->assertDatabaseHas('carts', ['id' => $recentEmpty->id]);
    }

    public function test_prune_respects_custom_day_options(): void
    {
        $guest = Cart::factory()->create(['user_id' => null, 'token' => hash('sha256', 'custom')]);
        $this->ageCart($guest, 4);

        $this->artisan('carts:prune', ['--days' => 3, '--empty-days' => 10])
            ->expectsOutputToContain('Pruned 1 guest cart(s) and 0 empty cart(s).')
            ->assertSuccessful();

        $this->assertDatabaseMissing('carts', ['id' => $guest->id]);

        $empty = Cart::factory()->create(['user_id' => null, 'token' => hash('sha256', 'custom-empty')]);
        $this->ageCart($empty, 5);

        $this->artisan('carts:prune', ['--days' => 30, '--empty-days' => 4])
            ->expectsOutputToContain('Pruned 0 guest cart(s) and 1 empty cart(s).')
            ->assertSuccessful();

        $this->assertDatabaseMissing('carts', ['id' => $empty->id]);
    }

    private function ageCart(Cart $cart, int $days): void
    {
        DB::table('carts')->where('id', $cart->id)->update([
            'updated_at' => now()->subDays($days),
        ]);
    }
}
