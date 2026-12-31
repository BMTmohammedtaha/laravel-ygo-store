<?php

namespace Tests\Feature\Admin;

use App\Enums\InventoryMovementType;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use App\Notifications\CustomerAccountStatusChanged;
use App\Notifications\LowStockNotification;
use App\Services\Content\StoreSettingService;
use App\Services\Inventory\InventoryService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Tests\TestCase;

class AccountEnforcementAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_low_stock_notification_fires_when_crossing_below_threshold_without_spam(): void
    {
        Notification::fake();

        $settings = app(StoreSettingService::class);
        $settings->setMany([
            'inventory.low_stock_threshold' => 3,
            'notifications.low_stock_enabled' => true,
            'notifications.admin_email' => 'alerts@ygostore.test',
        ]);

        $inventory = app(InventoryService::class);
        $product = Product::factory()->withStock(4)->create();

        // 4 -> 3 hits threshold, does not drop below.
        $inventory->adjust($product, -1, InventoryMovementType::Sale);
        Notification::assertNothingSent();

        // 3 -> 2 crosses below threshold -> fires once.
        $inventory->adjust($product, -1, InventoryMovementType::Sale);
        Notification::assertSentOnDemand(
            LowStockNotification::class,
            function (LowStockNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($product): bool {
                $this->assertInstanceOf(ShouldQueue::class, $notification);
                $this->assertSame(['mail'], $channels);

                return $notification->product->is($product)
                    && $notification->stockQuantity === 2
                    && $notification->threshold === 3
                    && $notifiable->routes['mail'] === 'alerts@ygostore.test';
            },
        );

        // 2 -> 1 is already below threshold -> no spam.
        Notification::fake();
        $inventory->adjust($product, -1, InventoryMovementType::Adjustment);
        Notification::assertNothingSent();
    }

    public function test_low_stock_respects_disabled_toggle_override_zero_threshold_and_fallback_email(): void
    {
        Notification::fake();
        config(['mail.from.address' => 'fallback@ygostore.test']);

        $settings = app(StoreSettingService::class);
        $settings->setMany([
            'inventory.low_stock_threshold' => 3,
            'notifications.low_stock_enabled' => false,
            'notifications.admin_email' => '',
        ]);

        $inventory = app(InventoryService::class);
        $disabledProduct = Product::factory()->withStock(5)->create();
        $inventory->adjust($disabledProduct, -4, InventoryMovementType::Damage);
        Notification::assertNothingSent();

        // Enable notifications; test per-product override (5) and fallback email.
        $settings->set('notifications.low_stock_enabled', true);
        $overrideProduct = Product::factory()->withStock(6)->create(['low_stock_threshold' => 5]);
        $inventory->adjust($overrideProduct, -2, InventoryMovementType::Sale);
        Notification::assertSentOnDemand(
            LowStockNotification::class,
            fn (LowStockNotification $n, array $c, AnonymousNotifiable $notifiable): bool => $n->product->is($overrideProduct)
                && $n->threshold === 5
                && $n->stockQuantity === 4
                && $notifiable->routes['mail'] === 'fallback@ygostore.test',
        );

        // Threshold 0 fires when dropping 1 -> 0.
        Notification::fake();
        $zeroThresholdProduct = Product::factory()->withStock(1)->create(['low_stock_threshold' => 0]);
        $inventory->adjust($zeroThresholdProduct, -1, InventoryMovementType::Sale);
        Notification::assertSentOnDemand(
            LowStockNotification::class,
            fn (LowStockNotification $n): bool => $n->product->is($zeroThresholdProduct)
                && $n->stockQuantity === 0
                && $n->threshold === 0,
        );
    }

    public function test_contact_notification_uses_recipient_setting_with_fallbacks(): void
    {
        Notification::fake();
        config(['mail.from.address' => 'system@ygostore.test']);

        $settings = app(StoreSettingService::class);
        $settings->setMany([
            'store.contact_recipient' => 'inbox@ygostore.test',
            'store.email' => 'store@ygostore.test',
        ]);

        $payload = [
            'name' => 'Yugi',
            'email' => 'yugi@example.com',
            'subject' => 'Question',
            'message' => 'Hello!',
            'website' => '',
        ];

        $this->post('/contact', $payload)->assertSessionHas('success');
        Notification::assertSentOnDemand(
            ContactMessageReceived::class,
            fn (ContactMessageReceived $n, array $c, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'inbox@ygostore.test',
        );

        Notification::fake();
        $settings->set('store.contact_recipient', '');
        $this->post('/contact', $payload)->assertSessionHas('success');
        Notification::assertSentOnDemand(
            ContactMessageReceived::class,
            fn (ContactMessageReceived $n, array $c, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'store@ygostore.test',
        );

        Notification::fake();
        $settings->set('store.email', '');
        $this->post('/contact', $payload)->assertSessionHas('success');
        Notification::assertSentOnDemand(
            ContactMessageReceived::class,
            fn (ContactMessageReceived $n, array $c, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'system@ygostore.test',
        );
    }

    public function test_inactive_user_cannot_login_including_two_factor_users(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $user->assignRole(Role::CUSTOMER);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        if (Features::canManageTwoFactorAuthentication()) {
            $twoFactorUser = User::factory()->withTwoFactor()->create(['is_active' => false]);
            $this->post('/login', [
                'email' => $twoFactorUser->email,
                'password' => 'password',
            ])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_deactivated_active_session_is_terminated_and_remember_token_rotated(): void
    {
        $customer = User::factory()->create([
            'is_active' => true,
            'remember_token' => 'old-remember-token',
        ]);
        $customer->assignRole(Role::CUSTOMER);

        $this->actingAs($customer)->get('/account')->assertOk();

        $customer->forceFill(['is_active' => false])->save();

        $this->actingAs($customer)
            ->get('/account')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNotSame('old-remember-token', $customer->fresh()->remember_token);

        // Staff deactivated mid-session hitting /admin is also kicked out.
        $staff = User::factory()->create(['is_active' => false, 'remember_token' => 'staff-token']);
        $staff->assignRole(Role::ADMIN);
        $this->actingAs($staff)
            ->get('/admin')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNotSame('staff-token', $staff->fresh()->remember_token);

        // Reactivating restores login immediately.
        $customer->forceFill(['is_active' => true])->save();
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($customer);
    }

    public function test_all_notifications_implement_should_queue(): void
    {
        $user = User::factory()->make();
        $product = Product::factory()->make();

        $this->assertInstanceOf(ShouldQueue::class, new CustomerAccountStatusChanged($user, false));
        $this->assertInstanceOf(ShouldQueue::class, new LowStockNotification($product, 1, 3));
    }
}
