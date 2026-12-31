<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_create_creates_a_verified_active_admin_with_a_hashed_password(): void
    {
        $this->seed();

        $this->artisan('admin:create', [
            'email' => ' OWNER@EXAMPLE.COM ',
            '--name' => 'Store Owner',
            '--password' => 'StoreOwner!2026',
        ])->assertSuccessful();

        $user = User::query()->where('email', 'owner@example.com')->firstOrFail();
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole(Role::ADMIN));
        $this->assertTrue(password_verify('StoreOwner!2026', $user->password));
    }

    public function test_admin_create_rejects_duplicate_email_and_weak_password(): void
    {
        $this->seed();
        User::factory()->create(['email' => 'existing@example.com']);

        $this->artisan('admin:create', [
            'email' => 'existing@example.com', '--name' => 'Store Owner', '--password' => 'StoreOwner!2026',
        ])->assertFailed();

        $this->artisan('admin:create', [
            'email' => 'new@example.com', '--name' => 'Store Owner', '--password' => 'short',
        ])->assertFailed();
    }

    public function test_admin_promote_activates_verifies_and_promotes_existing_customer_idempotently(): void
    {
        $this->seed();
        $user = User::factory()->create(['email' => 'customer@example.com', 'email_verified_at' => null, 'is_active' => false]);

        $this->artisan('admin:promote', ['email' => $user->email])->assertSuccessful();
        $user->refresh();
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole(Role::ADMIN));
        $this->artisan('admin:promote', ['email' => $user->email])->assertSuccessful();
    }

    public function test_admin_promote_rejects_unknown_user(): void
    {
        $this->artisan('admin:promote', ['email' => 'missing@example.com'])->assertFailed();
    }

    public function test_environment_example_lists_production_controls_without_real_secrets(): void
    {
        $contents = file_get_contents(base_path('.env.example'));
        $this->assertIsString($contents);

        foreach (['APP_ENV=', 'APP_DEBUG=', 'APP_URL=', 'APP_KEY=', 'DB_CONNECTION=', 'SESSION_ENCRYPT=', 'SESSION_SECURE_COOKIE=', 'SESSION_HTTP_ONLY=', 'SESSION_SAME_SITE=', 'CACHE_STORE=', 'QUEUE_CONNECTION=', 'MAIL_MAILER=', 'TRUSTED_PROXIES=', 'INERTIA_SSR_ENABLED='] as $key) {
            $this->assertStringContainsString($key, $contents);
        }

        $this->assertStringNotContainsString('DB_PASSWORD=secret', $contents);
        $this->assertStringNotContainsString('MAIL_PASSWORD=secret', $contents);
    }

    public function test_database_seeder_is_idempotent_and_does_not_create_demo_catalog_data(): void
    {
        $this->seed();
        $roles = Role::query()->count();
        $this->seed();

        $this->assertSame($roles, Role::query()->count());
        $this->assertSame(0, Product::query()->count());
        $this->assertSame(0, User::query()->count());
    }

    public function test_ssr_is_disabled_by_default_and_health_route_is_public(): void
    {
        $this->assertFalse((bool) config('inertia.ssr.enabled'));
        $this->get('/up')->assertOk();
    }
}
