<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Baladiya;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\Wilaya;
use App\Services\Content\StoreSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FreeShippingTest extends TestCase
{
    use RefreshDatabase;

    private function wilayaAndBaladiya(string $code = '16'): array
    {
        $wilaya = Wilaya::query()->firstOrCreate(
            ['code' => $code],
            ['name_fr' => 'Test Wilaya '.$code],
        );

        $baladiya = Baladiya::query()->firstOrCreate(
            ['code' => $code.'0001'],
            [
                'wilaya_id' => $wilaya->id,
                'name_fr' => 'Test Baladiya '.$code,
            ],
        );

        return [$wilaya, $baladiya];
    }

    private function freeShippingMethod(): ShippingMethod
    {
        return ShippingMethod::query()->updateOrCreate(
            ['code' => 'free-shipping'],
            [
                'name' => 'Free shipping',
                'description' => 'Free delivery to eligible wilayas.',
                'rate_cents' => 0,
                'free_over_cents' => null,
                'is_active' => true,
                'sort_order' => 0,
            ],
        );
    }

    private function standardShippingMethod(): ShippingMethod
    {
        return ShippingMethod::query()->updateOrCreate(
            ['code' => 'standard'],
            [
                'name' => 'Standard Shipping',
                'description' => 'Tracked delivery.',
                'rate_cents' => 599,
                'free_over_cents' => null,
                'is_active' => true,
                'sort_order' => 1,
            ],
        );
    }

    private function cartWith(User $user, int $price = 1000): Cart
    {
        $product = Product::factory()->create([
            'price_cents' => $price,
            'stock_quantity' => 5,
            'type' => ProductType::Accessory,
        ]);

        $cart = Cart::forUser($user);
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price_cents' => $product->price_cents,
        ]);

        return $cart;
    }

    public function test_free_shipping_method_appears_when_wilaya_is_eligible(): void
    {
        $this->freeShippingMethod();
        $this->standardShippingMethod();

        [$wilaya, $baladiya] = $this->wilayaAndBaladiya('16');

        app(StoreSettingService::class)->set(
            'shipping.free_wilaya_ids',
            [$wilaya->id],
        );

        $user = User::factory()->create();
        $this->cartWith($user);

        $response = $this->actingAs($user)->get(route('checkout.show', [
            'baladiya_id' => $baladiya->id,
        ]));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('storefront/checkout')
                ->where('freeShippingEligible', true)
                ->where('quote.shipping_is_free', true)
                ->where('quote.shipping_total_cents', 0)
                ->where('selectedShippingMethodId', $this->freeShippingMethod()->id));
    }

    public function test_free_shipping_method_hidden_when_wilaya_not_eligible(): void
    {
        $this->freeShippingMethod();
        $this->standardShippingMethod();

        [$wilaya, $baladiya] = $this->wilayaAndBaladiya('16');

        $user = User::factory()->create();
        $this->cartWith($user);

        $response = $this->actingAs($user)->get(route('checkout.show', [
            'baladiya_id' => $baladiya->id,
        ]));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('storefront/checkout')
                ->where('freeShippingEligible', false));
    }

    public function test_free_shipping_order_placement_sets_zero_shipping(): void
    {
        Notification::fake();

        $this->freeShippingMethod();
        $this->standardShippingMethod();

        [$wilaya, $baladiya] = $this->wilayaAndBaladiya('16');

        app(StoreSettingService::class)->set(
            'shipping.free_wilaya_ids',
            [$wilaya->id],
        );

        $user = User::factory()->create();
        $this->cartWith($user);

        $response = $this->actingAs($user)->post('/checkout', [
            'shipping_method_id' => $this->freeShippingMethod()->id,
            'payment_method' => 'manual',
            'billing_same_as_shipping' => true,
            'shipping' => [
                'first_name' => 'Test',
                'last_name' => 'Buyer',
                'line_1' => '1 Main St',
                'baladiya_id' => $baladiya->id,
                'postal_code' => '16000',
                'country' => 'DZ',
            ],
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('orders.confirmation', $order));
        $this->assertSame(0, $order->shipping_total_cents);
        $this->assertSame($this->freeShippingMethod()->id, $order->shipping_method_id);
    }

    public function test_free_shipping_rejected_for_ineligible_wilaya(): void
    {
        Notification::fake();

        $this->freeShippingMethod();
        $this->standardShippingMethod();

        [$wilaya, $baladiya] = $this->wilayaAndBaladiya('16');

        app(StoreSettingService::class)->set(
            'shipping.free_wilaya_ids',
            [$wilaya->id],
        );

        $user = User::factory()->create();
        $this->cartWith($user);

        $otherWilaya = Wilaya::query()->create(['code' => '31', 'name_fr' => 'Other']);
        $otherBaladiya = Baladiya::query()->create([
            'code' => '310001',
            'wilaya_id' => $otherWilaya->id,
            'name_fr' => 'Other Baladiya',
        ]);

        $response = $this->actingAs($user)->post('/checkout', [
            'shipping_method_id' => $this->freeShippingMethod()->id,
            'payment_method' => 'manual',
            'billing_same_as_shipping' => true,
            'shipping' => [
                'first_name' => 'Test',
                'last_name' => 'Buyer',
                'line_1' => '1 Main St',
                'baladiya_id' => $otherBaladiya->id,
                'postal_code' => '16000',
                'country' => 'DZ',
            ],
        ]);

        $response->assertSessionHasErrors('shipping_method_id');
        $this->assertDatabaseCount('orders', 0);
    }

    protected function setUp(): void
    {
        parent::setUp();
    }
}
