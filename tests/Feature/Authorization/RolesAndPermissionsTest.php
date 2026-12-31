<?php

namespace Tests\Feature\Authorization;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\RoleProvisioner;
use Carbon\CarbonInterface;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_permission_seeder_is_complete_and_idempotent(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('permissions', 24);
        $this->assertCount(24, Role::query()->where('name', 'admin')->firstOrFail()->permissions);
        $this->assertCount(0, Role::query()->where('name', 'customer')->firstOrFail()->permissions);
        $this->assertCount(6, Role::query()->where('name', 'product_owner')->firstOrFail()->permissions);

        $this->seed(RolePermissionSeeder::class);

        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('permissions', 24);
    }

    public function test_admin_role_is_provisioned_without_seeding(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->can('admin.access'));
        $this->assertTrue($admin->can('orders.refund'));
        $this->assertDatabaseCount('permissions', 24);
    }

    public function test_user_role_helpers_and_permission_gate_work_for_non_admin_roles(): void
    {
        $user = User::factory()->create();
        $permission = Permission::query()->create([
            'name' => 'reports.view',
            'label' => 'View reports',
            'group' => 'reports',
        ]);
        $role = Role::factory()->create(['name' => 'report_viewer']);
        $role->permissions()->attach($permission);

        $user->assignRole($role);

        $this->assertTrue($user->hasRole('report_viewer'));
        $this->assertTrue($user->hasAnyRole(['customer', 'report_viewer']));
        $this->assertTrue($user->hasPermission('reports.view'));
        $this->assertTrue(Gate::forUser($user)->allows('reports.view'));
        $this->assertFalse($user->can('admin.access'));

        $user->removeRole($role);

        $this->assertFalse($user->hasRole('report_viewer'));
        $user->syncRoles(['customer']);
        $this->assertTrue($user->hasRole('customer'));
    }

    public function test_admin_middleware_redirects_guests_and_denies_customers(): void
    {
        $uri = '/_test/admin-'.Str::lower(Str::random(8));
        Route::middleware(['web', 'auth', 'admin'])->get($uri, fn () => 'allowed');

        $guestResponse = $this->get($uri);
        $guestResponse->assertRedirect(route('login'));

        $customer = User::factory()->create();
        $this->actingAs($customer)->get($uri)
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('errors/error')->where('status', 403));

        $this->actingAs($customer)->getJson($uri)->assertForbidden()->assertJsonStructure(['message']);
    }

    public function test_admin_middleware_allows_an_admin(): void
    {
        $uri = '/_test/admin-'.Str::lower(Str::random(8));
        Route::middleware(['web', 'auth', 'admin'])->get($uri, fn () => 'allowed');

        $this->actingAs(User::factory()->admin()->create())
            ->get($uri)
            ->assertOk()
            ->assertSeeText('allowed');
    }

    public function test_provisioner_can_ensure_customer_without_prior_seeding(): void
    {
        $customer = app(RoleProvisioner::class)->ensure('customer');

        $this->assertSame('customer', $customer->name);
        $this->assertTrue($customer->is_system);
        $this->assertCount(0, $customer->permissions);
    }

    public function test_store_user_fields_are_cast_and_nullable(): void
    {
        $user = User::factory()->create([
            'phone' => '+1 555 0100',
            'avatar_path' => 'avatars/user.webp',
            'is_active' => false,
            'last_login_at' => now(),
        ]);

        $this->assertSame('+1 555 0100', $user->phone);
        $this->assertSame('avatars/user.webp', $user->avatar_path);
        $this->assertFalse($user->is_active);
        $this->assertInstanceOf(CarbonInterface::class, $user->last_login_at);
        $this->assertTrue(User::factory()->create()->is_active);
    }
}
