<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\Auth\RoleProvisioner;
use App\Services\Checkout\CheckoutCalculator;
use App\Services\Content\StoreSettingService;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsAndShippingAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_groups_validate_persist_and_enforce_group_permissions(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create();
        $customer->assignRole(Role::CUSTOMER);

        $this->get('/admin/settings')->assertRedirect('/login');
        $this->actingAs($customer)->get('/admin/settings')->assertForbidden();

        // Tax-only staff can view/update ONLY tax group.
        $taxRole = $this->roleWithPermissions('tax_staff', ['admin.access', 'tax.manage']);
        $taxUser = User::factory()->create();
        $taxUser->roles()->attach($taxRole);

        $this->actingAs($taxUser)->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('allowed_groups', ['tax'])
                ->missing('values.general')
                ->missing('values.checkout.checkout_require_account'));

        $this->actingAs($taxUser)->patch('/admin/settings', [
            'group' => 'general',
            'store_name' => 'Nope',
            'store_email' => 'nope@example.com',
            'inventory_low_stock_threshold' => 3,
        ])->assertForbidden();

        $this->actingAs($taxUser)->patch('/admin/settings', [
            'group' => 'tax',
            'tax_enabled' => true,
            'tax_rate_percent' => '8.25',
            'tax_prices_include_tax' => false,
            'tax_apply_to_shipping' => true,
        ])->assertSessionHasNoErrors();

        $settings = app(StoreSettingService::class);
        $this->assertTrue((bool) $settings->get('tax.enabled'));
        $this->assertSame(825, $settings->get('tax.rate_bps'));
        $this->assertTrue((bool) $settings->get('tax.apply_to_shipping'));

        // Activity log records changed keys only.
        $this->assertDatabaseHas('activity_logs', ['event' => 'settings.updated']);

        // Settings-only staff can update general/currency/checkout/notifications/payments, NOT tax.
        $settingsRole = $this->roleWithPermissions('settings_staff', ['admin.access', 'settings.manage']);
        $settingsUser = User::factory()->create();
        $settingsUser->roles()->attach($settingsRole);

        $this->actingAs($settingsUser)->patch('/admin/settings', [
            'group' => 'tax',
            'tax_enabled' => false,
            'tax_rate_percent' => '0',
            'tax_prices_include_tax' => false,
            'tax_apply_to_shipping' => false,
        ])->assertForbidden();

        // checkout.require_account is NOT exposed.
        $this->actingAs($admin)->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('allowed_groups', ['general', 'currency', 'tax', 'checkout', 'notifications', 'payments', 'shipping', 'zr_express'])
                ->where('values.checkout', ['orders_unpaid_expiry_hours' => 48]));

        // Validation errors.
        $this->actingAs($admin)->patch('/admin/settings', [
            'group' => 'currency',
            'currency_code' => 'US',
            'currency_symbol' => '$',
            'currency_locale' => 'en_US',
        ])->assertSessionHasErrors('currency_code');

        $this->actingAs($admin)->patch('/admin/settings', [
            'group' => 'tax',
            'tax_enabled' => true,
            'tax_rate_percent' => '150',
            'tax_prices_include_tax' => false,
            'tax_apply_to_shipping' => false,
        ])->assertSessionHasErrors('tax_rate_percent');

        $this->actingAs($admin)->patch('/admin/settings', [
            'group' => 'checkout',
            'orders_unpaid_expiry_hours' => 999,
        ])->assertSessionHasErrors('orders_unpaid_expiry_hours');

        // Verify tax effect on CheckoutCalculator.
        $product = Product::factory()->create(['price_cents' => 10000, 'stock_quantity' => 5]);
        $cart = Cart::factory()->create(['user_id' => $customer->id, 'currency' => 'USD']);
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 1, 'unit_price_cents' => 10000]);
        $quote = app(CheckoutCalculator::class)->quote($cart);
        $this->assertSame(825, $quote['tax_total_cents']);

        // Verify unpaid expiry hours effect on artisan command.
        $this->actingAs($admin)->patch('/admin/settings', [
            'group' => 'checkout',
            'orders_unpaid_expiry_hours' => 2,
        ])->assertSessionHasNoErrors();

        $oldOrder = Order::factory()->create([
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'placed_at' => now()->subHours(3),
        ]);
        $recentOrder = Order::factory()->create([
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'placed_at' => now()->subHour(),
        ]);

        $this->artisan('orders:expire-unpaid')->assertSuccessful();
        $this->assertSame(OrderStatus::Cancelled, $oldOrder->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $recentOrder->fresh()->status);
    }

    public function test_payment_methods_and_shipping_methods_management(): void
    {
        $admin = $this->admin();

        // Reject disabling all payment methods or unknown gateway.
        $this->actingAs($admin)->patch('/admin/payment-methods', [
            'enabled_methods' => [],
            'manual_instructions' => 'Wire',
        ])->assertSessionHasErrors('enabled_methods');

        $this->actingAs($admin)->patch('/admin/payment-methods', [
            'enabled_methods' => ['crypto'],
            'manual_instructions' => 'Wire',
        ])->assertSessionHasErrors('enabled_methods.0');

        // Enable only manual with custom instructions.
        $this->actingAs($admin)->patch('/admin/payment-methods', [
            'enabled_methods' => ['manual'],
            'manual_instructions' => 'Send transfer to IBAN-123.',
        ])->assertSessionHasNoErrors();

        $gateways = app(PaymentGatewayManager::class);
        $this->assertSame(['manual'], $gateways->enabledKeys());

        $this->expectException(ValidationException::class);
        $gateways->resolve('cash_on_delivery');
    }

    public function test_shipping_methods_crud_preserves_order_snapshot_on_delete(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/shipping-methods', [
            'name' => 'Express Courier',
            'code' => '  EXPRESS-COURIER  ',
            'description' => 'Next day delivery',
            'rate' => '14.95',
            'free_over' => '100.00',
            'is_active' => true,
            'sort_order' => 1,
        ])->assertSessionHasNoErrors();

        $method = ShippingMethod::query()->where('code', 'express-courier')->firstOrFail();
        $this->assertSame(1495, $method->rate_cents);
        $this->assertSame(10000, $method->free_over_cents);

        $order = Order::factory()->create([
            'shipping_method_id' => $method->id,
            'shipping_method_name' => $method->name,
        ]);

        $this->actingAs($admin)->delete('/admin/shipping-methods/'.$method->id)
            ->assertRedirect('/admin/shipping-methods');

        $this->assertDatabaseMissing('shipping_methods', ['id' => $method->id]);
        $order->refresh();
        $this->assertNull($order->shipping_method_id);
        $this->assertSame('Express Courier', $order->shipping_method_name);

        // Permission check.
        $shippingRole = $this->roleWithPermissions('ship_only', ['admin.access', 'shipping.manage']);
        $shipUser = User::factory()->create();
        $shipUser->roles()->attach($shippingRole);
        $this->actingAs($shipUser)->get('/admin/shipping-methods')->assertOk();
        $this->actingAs($shipUser)->get('/admin/payment-methods')->assertForbidden();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::ADMIN);

        return $user;
    }

    /** @param list<string> $permissionNames */
    private function roleWithPermissions(string $name, array $permissionNames): Role
    {
        if (! Role::query()->where('name', Role::ADMIN)->exists()) {
            app(RoleProvisioner::class)->ensure(Role::ADMIN);
        }

        $role = Role::query()->create(['name' => $name, 'label' => ucfirst($name), 'is_system' => false]);
        $role->permissions()->sync(Permission::query()->whereIn('name', $permissionNames)->pluck('id')->all());

        return $role;
    }
}
