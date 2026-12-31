<?php

namespace Tests\Feature\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\CartCalculator;
use App\Services\Content\StoreSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CartCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_totals_count_and_formatted_values_use_current_prices(): void
    {
        $user = User::factory()->create();
        $first = Product::factory()->withStock(5)->create(['price_cents' => 1000]);
        $second = Product::factory()->withStock(5)->create(['price_cents' => 2599]);

        $this->actingAs($user)->post(route('cart.items.store'), ['product_id' => $first->id, 'quantity' => 2]);
        $this->actingAs($user)->post(route('cart.items.store'), ['product_id' => $second->id, 'quantity' => 1]);

        $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();
        $payload = app(CartCalculator::class)->handle($cart);

        $this->assertSame(4599, $payload['subtotal_cents']);
        $this->assertSame(3, $payload['item_count']);
        $this->assertSame(3, $payload['count']);
        $this->assertSame(2, $payload['line_count']);
        $this->assertSame('USD', $payload['currency']);
        $this->assertFalse($payload['has_issues']);
        $this->assertFalse($payload['has_blocking_issues']);
        $this->assertNotEmpty($payload['subtotal_formatted']);
        $this->assertSame(2000, $payload['items'][0]['line_total_cents']);
        $this->assertSame(2599, $payload['items'][1]['line_total_cents']);
        $this->assertSame('ok', $payload['items'][0]['availability']);
    }

    public function test_price_change_is_detected_and_current_price_is_used(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock(5)->create(['price_cents' => 1000]);
        $this->actingAs($user)->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 2]);

        $product->update(['price_cents' => 1200]);

        $this->actingAs($user)
            ->get(route('cart.show'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('cart.items.0.unit_price_cents', 1200)
                ->where('cart.items.0.previous_price_cents', 1000)
                ->where('cart.items.0.price_changed', true)
                ->where('cart.items.0.line_total_cents', 2400)
                ->where('cart.subtotal_cents', 2400)
                ->where('cart.has_issues', true)
                ->where('cart.has_blocking_issues', false));
    }

    public function test_availability_states_for_archived_out_of_stock_trashed_and_insufficient_stock(): void
    {
        $cart = Cart::factory()->create();

        $ok = Product::factory()->withStock(5)->create(['price_cents' => 100]);
        $insufficient = Product::factory()->withStock(2)->create(['price_cents' => 200]);
        $outOfStock = Product::factory()->withStock(0)->create(['price_cents' => 300]);
        $archived = Product::factory()->archived()->withStock(5)->create(['price_cents' => 400]);
        $trashed = Product::factory()->withStock(5)->create(['price_cents' => 500]);
        $trashed->delete();

        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $ok->id, 'quantity' => 2, 'unit_price_cents' => 100]);
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $insufficient->id, 'quantity' => 3, 'unit_price_cents' => 200]);
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $outOfStock->id, 'quantity' => 1, 'unit_price_cents' => 300]);
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $archived->id, 'quantity' => 1, 'unit_price_cents' => 400]);
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $trashed->id, 'quantity' => 1, 'unit_price_cents' => 500]);

        $payload = app(CartCalculator::class)->handle($cart);
        $byProduct = collect($payload['items'])->keyBy('product_id');

        $this->assertSame('ok', $byProduct[$ok->id]['availability']);
        $this->assertSame('insufficient_stock', $byProduct[$insufficient->id]['availability']);
        $this->assertSame('Only 2 available.', $byProduct[$insufficient->id]['availability_message']);
        $this->assertSame(2, $byProduct[$insufficient->id]['max_quantity']);
        $this->assertSame('unavailable', $byProduct[$outOfStock->id]['availability']);
        $this->assertSame('unavailable', $byProduct[$archived->id]['availability']);
        $this->assertSame('unavailable', $byProduct[$trashed->id]['availability']);
        $this->assertTrue($payload['has_blocking_issues']);
        $this->assertSame(200 + 600 + 300 + 400 + 500, $payload['subtotal_cents']);
    }

    public function test_calculator_eager_loads_relations_for_multiple_lines(): void
    {
        $cart = Cart::factory()->create();

        foreach (range(1, 5) as $index) {
            $product = Product::factory()->withStock(5)->create(['price_cents' => 100 * $index]);
            CartItem::factory()->create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price_cents' => 100 * $index,
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $payload = app(CartCalculator::class)->calculate($cart);

        $this->assertCount(5, $payload['items']);
        $this->assertLessThanOrEqual(12, count(DB::getQueryLog()));
    }

    public function test_currency_setting_applies_to_new_carts(): void
    {
        app(StoreSettingService::class)->set('currency.code', 'EUR');
        $product = Product::factory()->withStock(5)->create(['price_cents' => 1000]);

        $this->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();

        $cart = Cart::query()->firstOrFail();
        $this->assertSame('EUR', $cart->currency);

        $payload = app(CartCalculator::class)->handle($cart);
        $this->assertSame('EUR', $payload['currency']);
        $this->assertStringContainsString('10.00', $payload['subtotal_formatted']);
    }
}
