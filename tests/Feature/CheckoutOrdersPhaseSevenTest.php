<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\ShippingMethod;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\User;
use App\Notifications\OrderConfirmation;
use App\Services\Content\StoreSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CheckoutOrdersPhaseSevenTest extends TestCase
{
    use RefreshDatabase;

    private function product(int $price = 1000, int $stock = 5): Product
    {
        return Product::factory()->create([
            'price_cents' => $price,
            'stock_quantity' => $stock,
            'type' => ProductType::Accessory,
        ]);
    }

    private function shippingMethod(array $overrides = []): ShippingMethod
    {
        return ShippingMethod::factory()->create(array_merge([
            'rate_cents' => 599,
            'free_over_cents' => null,
            'is_active' => true,
        ], $overrides));
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'label' => 'Admin', 'is_system' => true]);
        $admin->roles()->attach($role);

        return $admin;
    }

    private function cartWith(User $user, Product $product, int $quantity = 1): Cart
    {
        $cart = Cart::forUser($user);
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price_cents' => $product->price_cents,
        ]);

        return $cart;
    }

    private function payload(ShippingMethod $method, array $overrides = []): array
    {
        return array_merge([
            'shipping_method_id' => $method->id,
            'payment_method' => 'manual',
            'shipping' => [
                'first_name' => 'Test',
                'last_name' => 'Buyer',
                'line_1' => '1 Main St',
                'city' => 'Springfield',
                'postal_code' => '12345',
                'country' => 'us',
                'save_address' => true,
                'label' => 'Warehouse',
            ],
        ], $overrides);
    }

    public function test_checkout_page_and_order_placement_with_coupon_tax_and_snapshots(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $product = $this->product(1000, 5);
        $method = $this->shippingMethod();
        $coupon = Coupon::factory()->fixed(100)->create(['code' => 'save10']);
        $this->cartWith($user, $product, 2);

        $settings = app(StoreSettingService::class);
        $settings->set('tax.enabled', true);
        $settings->set('tax.rate_bps', 1000);
        $settings->set('tax.prices_include_tax', false);

        $this->actingAs($user)
            ->get('/checkout')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('storefront/checkout')
                ->has('shippingMethods', 1)
                ->where('selectedShippingMethodId', $method->id)
                ->where('quote.subtotal_cents', 2000)
                ->where('quote.shipping_total_cents', 599)
                ->where('coupon', null));

        $this->actingAs($user)
            ->post('/checkout/coupon', ['code' => ' save10 '])
            ->assertRedirect();
        $this->assertSame('SAVE10', session('checkout.coupon_code'));

        $response = $this->actingAs($user)->post('/checkout', $this->payload($method, [
            'billing_same_as_shipping' => true,
            'customer_note' => 'Leave at door',
        ]));
        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('orders.confirmation', $order));

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertMatchesRegularExpression('/^YGO-\d{6}-[A-Z2-9]{6}$/', $order->order_number);
        $this->assertSame(2000, $order->subtotal_cents);
        $this->assertSame(100, $order->discount_total_cents);
        $this->assertSame(599, $order->shipping_total_cents);
        $this->assertSame(190, $order->tax_total_cents);
        $this->assertSame(2689, $order->grand_total_cents);
        $this->assertSame('SAVE10', $order->coupon_code);
        $this->assertSame($method->id, $order->shipping_method_id);
        $this->assertSame($method->name, $order->shipping_method_name);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('order_addresses', 1);
        $this->assertDatabaseHas('addresses', ['user_id' => $user->id, 'label' => 'Warehouse', 'country' => 'US', 'is_default_shipping' => 1]);
        $this->assertDatabaseHas('coupon_usages', ['coupon_id' => $coupon->id, 'order_id' => $order->id, 'discount_cents' => 100]);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'pending', 'method' => 'manual', 'amount_cents' => 2689]);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'quantity_delta' => -2, 'type' => 'sale', 'reference_id' => $order->id]);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertNull(session('checkout.coupon_code'));
        $this->assertSame('accessory', $order->items->first()->product_snapshot['product_type']);

        Notification::assertSentOnDemand(OrderConfirmation::class, fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === $user->email);

        $this->actingAs($user)->get(route('orders.confirmation', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('orders/confirmation')
                ->where('order.order_number', $order->order_number)
                ->where('order.grand_total_cents', 2689)
                ->has('payment_instructions'));

        $this->actingAs(User::factory()->create())->get(route('orders.confirmation', $order))->assertForbidden();
        auth()->logout();
        $this->get(route('orders.confirmation', $order))->assertRedirect(route('login'));

        $originalName = $product->name;
        $product->update(['name' => 'Changed', 'price_cents' => 9999]);
        $this->assertSame($originalName, $order->fresh()->items->first()->product_name);
        $this->assertSame(1000, $order->fresh()->items->first()->unit_price_cents);
    }

    public function test_admin_order_lifecycle_payment_shipments_refund_and_print_documents(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $buyer = User::factory()->create();
        $product = $this->product(1000, 5);
        $method = $this->shippingMethod(['rate_cents' => 0]);
        $this->cartWith($buyer, $product, 1);
        $this->actingAs($buyer)->post('/checkout', $this->payload($method));
        $order = Order::query()->firstOrFail();
        $this->assertSame(4, $product->fresh()->stock_quantity);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => 'processing'])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->post(route('admin.orders.cancel', $order), ['reason' => 'changed mind'])
            ->assertRedirect();
        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertNotNull($order->restocked_at);
        $this->assertSame(5, $product->fresh()->stock_quantity);

        $product->update(['status' => 'active']);
        $this->cartWith($buyer, $product, 1);
        $this->actingAs($buyer)->post('/checkout', $this->payload($method));
        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(OrderStatus::Pending, $order->status);

        $this->actingAs($admin)->patch(route('admin.orders.payment', $order))->assertRedirect();
        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertNotNull($order->confirmed_at);
        $this->assertNotNull($order->payments()->first()->paid_at);

        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['transition' => 'processing'])->assertRedirect();
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);

        $this->actingAs($admin)->post(route('admin.orders.shipments.store', $order), [
            'carrier' => 'DHL',
            'tracking_number' => 'TRACK123',
            'tracking_url' => 'https://example.com/track',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Shipped, $order->status);
        $this->assertNotNull($order->shipped_at);
        $shipment = $order->shipments()->firstOrFail();
        $this->assertSame('shipped', $shipment->status->value);

        $this->actingAs($admin)->patch(route('admin.orders.shipments.update', [$order, $shipment]), [
            'status' => 'delivered',
        ])->assertRedirect();
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->delivered_at);

        $this->actingAs($admin)->get(route('admin.orders.invoice', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Test Buyer')
            ->assertDontSee('<script>', false);

        $this->actingAs($admin)->get(route('admin.orders.packing-slip', $order))
            ->assertOk()
            ->assertSee($order->order_number);

        $this->actingAs($admin)->post(route('admin.orders.refund', $order), [
            'amount' => '5.00',
            'restock' => true,
            'reason' => 'damaged',
        ])->assertRedirect();

        $order->refresh();
        $payment = $order->payments()->firstOrFail();
        $this->assertSame(500, $payment->refunded_amount_cents);
        $this->assertSame(PaymentStatus::PartiallyRefunded, $payment->status);
        $this->assertSame(PaymentStatus::PartiallyRefunded, $order->payment_status);
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertNotNull($order->restocked_at);
        $this->assertSame(5, $product->fresh()->stock_quantity);

        $this->actingAs($admin)->post(route('admin.orders.refund', $order), [
            'amount' => '5.00',
            'restock' => true,
        ])->assertSessionHasErrors('restock');

        $this->actingAs($admin)->post(route('admin.orders.refund', $order), [
            'amount' => '5.00',
        ])->assertRedirect();
        $order->refresh();
        $this->assertSame(PaymentStatus::Refunded, $order->payment_status);
        $this->assertSame(OrderStatus::Refunded, $order->status);
        $this->assertNotNull($order->refunded_at);
    }

    public function test_expire_unpaid_command_cancels_only_old_pending_unpaid_orders_and_restocks(): void
    {
        Notification::fake();
        $product = $this->product(1000, 5);
        $old = Order::factory()->create([
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'placed_at' => now()->subHours(72),
        ]);
        $old->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'product_type' => ProductType::Accessory,
            'unit_price_cents' => 1000,
            'quantity' => 1,
            'line_total_cents' => 1000,
        ]);
        $recent = Order::factory()->create([
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'placed_at' => now()->subHours(2),
        ]);
        $paid = Order::factory()->paid()->create([
            'status' => OrderStatus::Pending,
            'placed_at' => now()->subHours(72),
        ]);

        $this->artisan('orders:expire-unpaid')->assertSuccessful();

        $this->assertSame(OrderStatus::Cancelled, $old->fresh()->status);
        $this->assertNotNull($old->fresh()->restocked_at);
        $this->assertSame(OrderStatus::Pending, $recent->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $paid->fresh()->status);
    }

    public function test_coupon_limits_and_invalid_coupon_apply(): void
    {
        $user = User::factory()->create();
        $product = $this->product(1000, 5);
        $method = $this->shippingMethod();
        $this->cartWith($user, $product, 1);
        $coupon = Coupon::factory()->fixed(200)->create([
            'code' => 'USED',
            'usage_limit' => 1,
        ]);
        $existingOrder = Order::factory()->create();
        $coupon->usages()->create([
            'user_id' => $user->id,
            'order_id' => $existingOrder->id,
            'discount_cents' => 200,
            'used_at' => now(),
        ]);

        $this->actingAs($user)
            ->post('/checkout/coupon', ['code' => 'USED'])
            ->assertSessionHasErrors('code');
        $this->assertNull(session('checkout.coupon_code'));

        $this->actingAs($user)
            ->post('/checkout/coupon', ['code' => 'NOPE'])
            ->assertSessionHasErrors('code');

        $existingOrder->update(['status' => OrderStatus::Cancelled]);
        $this->actingAs($user)
            ->post('/checkout/coupon', ['code' => 'USED'])
            ->assertRedirect();
        $this->assertSame('USED', session('checkout.coupon_code'));

        $this->actingAs($user)->delete('/checkout/coupon')->assertRedirect();
        $this->assertNull(session('checkout.coupon_code'));
    }
}
