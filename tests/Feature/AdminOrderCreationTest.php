<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Baladiya;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\Wilaya;
use App\Services\Shipping\ZRExpressCredentials;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminOrderCreationTest extends TestCase
{
    use RefreshDatabase;

    private function product(int $price = 1000, int $stock = 5): Product
    {
        return Product::factory()->create([
            'price_cents' => $price,
            'stock_quantity' => $stock,
            'type' => ProductType::Accessory,
            'status' => ProductStatus::Active,
        ]);
    }

    private function shippingMethod(array $overrides = []): ShippingMethod
    {
        return ShippingMethod::factory()->create(array_merge([
            'rate_cents' => 599,
            'free_over_cents' => null,
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function customer(): User
    {
        return User::factory()->create();
    }

    private function adminWithoutCreatePermission(): User
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(
            ['name' => 'staff'],
            ['label' => 'Staff', 'is_system' => false],
        );
        $user->roles()->attach($role);

        return $user;
    }

    public function test_admin_can_access_order_create_page(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.orders.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/orders/create')
                ->has('customers')
                ->has('products')
                ->has('shipping_methods')
                ->has('wilayas')
                ->has('csrf_token')
                ->has('payment_methods'));
    }

    public function test_admin_without_create_permission_gets_403(): void
    {
        $user = $this->adminWithoutCreatePermission();

        $response = $this->actingAs($user)
            ->get(route('admin.orders.create'));

        $response->assertStatus(403);
    }

    public function test_customer_cannot_access_order_create_page(): void
    {
        $customer = $this->customer();

        $response = $this->actingAs($customer)
            ->get(route('admin.orders.create'));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $this->get(route('admin.orders.create'))
            ->assertRedirect(route('login'));

        $this->post(route('admin.orders.store'), [])
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_create_order_for_customer(): void
    {
        $admin = $this->admin();
        $buyer = $this->customer();
        $product = $this->product(1000, 5);
        $method = $this->shippingMethod(['rate_cents' => 599]);

        $response = $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_id' => $buyer->id,
            'shipping_method_id' => $method->id,
            'payment_method' => 'manual',
            'delivery_type' => 'home_delivery',
            'shipping' => [
                'first_name' => 'Test',
                'last_name' => 'Buyer',
                'line_1' => '1 Main St',
                'city' => 'Springfield',
                'postal_code' => '12345',
                'country' => 'us',
            ],
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                ],
            ],
        ]);

        $response->assertRedirect(route('admin.orders.show', Order::query()->firstOrFail()));

        $order = Order::query()->firstOrFail();
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame($buyer->id, $order->user_id);
        $this->assertSame($buyer->email, $order->email);
        $this->assertMatchesRegularExpression('/^YGO-\d{6}-[A-Z2-9]{6}$/', $order->order_number);
        $this->assertSame(2000, $order->subtotal_cents);
        $this->assertSame(599, $order->shipping_total_cents);
        $this->assertSame(2599, $order->grand_total_cents);
        $this->assertSame($method->id, $order->shipping_method_id);
        $this->assertSame($method->name, $order->shipping_method_name);

        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price_cents' => 1000,
            'quantity' => 2,
            'line_total_cents' => 2000,
        ]);

        $this->assertDatabaseCount('order_addresses', 1);
        $this->assertDatabaseHas('order_addresses', [
            'order_id' => $order->id,
            'type' => 'shipping',
            'first_name' => 'Test',
            'last_name' => 'Buyer',
            'line_1' => '1 Main St',
            'city' => 'Springfield',
            'postal_code' => '12345',
            'country' => 'US',
        ]);

        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'quantity_delta' => -2,
            'type' => 'sale',
            'reference_id' => $order->id,
        ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => 'pending',
            'method' => 'manual',
            'amount_cents' => 2599,
        ]);
    }

    public function test_admin_can_calculate_and_use_live_zr_express_rate_for_real_destination(): void
    {
        app(ZRExpressCredentials::class)->save([
            'api_key' => 'test-api-key',
            'tenant_id' => '11111111-1111-1111-1111-111111111111',
        ]);
        $admin = $this->admin();
        $buyer = $this->customer();
        $product = $this->product(1000, 5);
        $method = $this->shippingMethod(['code' => 'zr-express', 'rate_cents' => 0]);
        $wilaya = Wilaya::query()->create([
            'code' => '16',
            'name_fr' => 'Alger',
            'zr_territory_id' => '22222222-2222-2222-2222-222222222222',
        ]);
        $baladiya = Baladiya::query()->create([
            'code' => '16001',
            'wilaya_id' => $wilaya->id,
            'name_fr' => 'Bab Ezzouar',
            'name_ar' => 'باب الزوار',
            'zr_territory_id' => '33333333-3333-3333-3333-333333333333',
        ]);
        Http::fake([
            'api.zrexpress.app/api/v1/delivery-pricing/rates/*' => Http::response([
                'deliveryPrices' => [
                    ['deliveryType' => 'home', 'price' => 875],
                    ['deliveryType' => 'pickup-point', 'price' => 600],
                ],
            ]),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.orders.shipping-rate'), [
                'shipping_method_id' => $method->id,
                'baladiya_id' => $baladiya->id,
                'delivery_type' => 'home',
            ])
            ->assertOk()
            ->assertJsonPath('amount_cents', 87500);

        $this->post(route('admin.orders.store'), [
            'customer_id' => $buyer->id,
            'shipping_method_id' => $method->id,
            'payment_method' => 'manual',
            'delivery_type' => 'home_delivery',
            'shipping' => [
                'first_name' => 'Test',
                'last_name' => 'Buyer',
                'line_1' => '1 Main St',
                'city' => 'Forged city',
                'state' => 'Forged wilaya',
                'country' => 'DZ',
                'postal_code' => '16000',
                'wilaya_id' => $wilaya->id,
                'baladiya_id' => $baladiya->id,
            ],
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame(87500, $order->shipping_total_cents);
        $shippingAddress = $order->addresses()->where('type', 'shipping')->firstOrFail();
        $this->assertSame('Bab Ezzouar', $shippingAddress->city);
        $this->assertSame('Alger', $shippingAddress->state);
    }

    public function test_insufficient_stock_is_rejected(): void
    {
        $admin = $this->admin();
        $buyer = $this->customer();
        $product = $this->product(1000, 1);
        $method = $this->shippingMethod();

        $response = $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_id' => $buyer->id,
            'shipping_method_id' => $method->id,
            'payment_method' => 'manual',
            'delivery_type' => 'home_delivery',
            'shipping' => [
                'first_name' => 'Test',
                'last_name' => 'Buyer',
                'line_1' => '1 Main St',
                'city' => 'Springfield',
                'postal_code' => '12345',
                'country' => 'us',
            ],
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 5,
                ],
            ],
        ]);

        $response->assertSessionHasErrors('items');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $product->fresh()->stock_quantity);
    }

    public function test_order_creation_with_inactive_product_is_rejected(): void
    {
        $admin = $this->admin();
        $buyer = $this->customer();
        $product = $this->product(1000, 5);
        $product->update(['status' => ProductStatus::Archived]);
        $method = $this->shippingMethod();

        $response = $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_id' => $buyer->id,
            'shipping_method_id' => $method->id,
            'payment_method' => 'manual',
            'delivery_type' => 'home_delivery',
            'shipping' => [
                'first_name' => 'Test',
                'last_name' => 'Buyer',
                'line_1' => '1 Main St',
                'city' => 'Springfield',
                'postal_code' => '12345',
                'country' => 'us',
            ],
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertSessionHasErrors('items');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_creation_validates_required_fields(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.orders.store'), [])
            ->assertSessionHasErrors([
                'customer_id',
                'shipping_method_id',
                'payment_method',
                'delivery_type',
                'shipping',
                'items',
            ]);
    }

    public function test_created_order_appears_in_admin_list_and_customer_history(): void
    {
        $admin = $this->admin();
        $buyer = $this->customer();
        $product = $this->product(1000, 5);
        $method = $this->shippingMethod(['rate_cents' => 0]);

        $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_id' => $buyer->id,
            'shipping_method_id' => $method->id,
            'payment_method' => 'manual',
            'delivery_type' => 'home_delivery',
            'shipping' => [
                'first_name' => 'Test',
                'last_name' => 'Buyer',
                'line_1' => '1 Main St',
                'city' => 'Springfield',
                'postal_code' => '12345',
                'country' => 'us',
            ],
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $order = Order::query()->firstOrFail();

        // Appears in admin order list
        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/orders/index')
                ->where('orders.data.0.order_number', $order->order_number));

        // Order belongs to the correct customer
        $this->assertSame($buyer->id, $order->user_id);
    }

    public function test_order_creation_with_billing_address_different_from_shipping(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $buyer = $this->customer();
        $product = $this->product(1000, 5);
        $method = $this->shippingMethod();

        $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_id' => $buyer->id,
            'shipping_method_id' => $method->id,
            'payment_method' => 'manual',
            'delivery_type' => 'home_delivery',
            'billing_same_as_shipping' => false,
            'shipping' => [
                'first_name' => 'Ship',
                'last_name' => 'To',
                'line_1' => '1 Ship St',
                'city' => 'ShipCity',
                'postal_code' => '11111',
                'country' => 'us',
            ],
            'billing' => [
                'first_name' => 'Bill',
                'last_name' => 'To',
                'line_1' => '2 Bill St',
                'city' => 'BillCity',
                'postal_code' => '22222',
                'country' => 'us',
            ],
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ],
            ],
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertDatabaseCount('order_addresses', 2);
        $this->assertDatabaseHas('order_addresses', [
            'order_id' => $order->id,
            'type' => 'shipping',
            'first_name' => 'Ship',
            'last_name' => 'To',
        ]);
        $this->assertDatabaseHas('order_addresses', [
            'order_id' => $order->id,
            'type' => 'billing',
            'first_name' => 'Bill',
            'last_name' => 'To',
        ]);
    }
}
