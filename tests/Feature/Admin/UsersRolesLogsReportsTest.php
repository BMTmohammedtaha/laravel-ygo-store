<?php

namespace Tests\Feature\Admin;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\ActivityLog;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\RoleProvisioner;
use App\Services\Content\StoreSettingService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UsersRolesLogsReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_users_crud_email_reset_and_security_guards(): void
    {
        Notification::fake();
        app(RoleProvisioner::class)->ensure(Role::ADMIN);
        app(RoleProvisioner::class)->ensure(Role::CUSTOMER);

        $admin = $this->admin();
        $customer = User::factory()->create();
        $customer->assignRole(Role::CUSTOMER);

        $staffRole = $this->roleWithPermissions('staff_manager', ['admin.access', 'users.manage', 'roles.manage']);
        $adminRole = Role::query()->where('name', Role::ADMIN)->firstOrFail();
        $customerRole = Role::query()->where('name', Role::CUSTOMER)->firstOrFail();

        // Customer target returns 404.
        $this->actingAs($admin)->get('/admin/users/'.$customer->id)->assertNotFound();

        // Cannot create user with customer-only role.
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'No Access',
            'email' => 'noaccess@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'roles' => [$customerRole->id],
            'is_active' => true,
        ])->assertSessionHasErrors('roles');

        // Create staff user -> email verified immediately.
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Staff One',
            'email' => 'staff1@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'roles' => [$staffRole->id],
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        $staff = User::query()->where('email', 'staff1@example.com')->firstOrFail();
        $this->assertNotNull($staff->email_verified_at);

        // Self-delete and self-deactivate blocked.
        $this->actingAs($admin)->delete('/admin/users/'.$admin->id)->assertSessionHasErrors('user');
        $this->actingAs($admin)->put('/admin/users/'.$admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'roles' => [$adminRole->id],
            'is_active' => false,
        ])->assertSessionHasErrors('is_active');

        // Last active admin role removal blocked.
        $this->actingAs($admin)->put('/admin/users/'.$admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'roles' => [$staffRole->id],
            'is_active' => true,
        ])->assertSessionHasErrors('roles');

        // Non-admin staff with users.manage cannot assign admin role or edit admin user.
        $this->actingAs($staff)->get('/admin/users/'.$admin->id.'/edit')->assertForbidden();
        $this->actingAs($staff)->put('/admin/users/'.$staff->id, [
            'name' => 'Staff Escalate',
            'email' => $staff->email,
            'roles' => [$adminRole->id],
            'is_active' => true,
        ])->assertForbidden();

        // Update staff email resets verification and sends notification; activity log omits password.
        $this->actingAs($admin)->put('/admin/users/'.$staff->id, [
            'name' => 'Staff Renamed',
            'email' => 'staff-new@example.com',
            'password' => 'NewSecretPass123!',
            'password_confirmation' => 'NewSecretPass123!',
            'roles' => [$staffRole->id],
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertNull($staff->email_verified_at);
        Notification::assertSentTo($staff, VerifyEmail::class);

        $log = ActivityLog::query()->where('event', 'admin_user.updated')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('NewSecretPass123!', json_encode($log->properties) ?: '');

        // Adding a second active admin allows deactivating/deleting the second admin.
        $secondAdmin = $this->admin();
        $this->actingAs($admin)->delete('/admin/users/'.$secondAdmin->id)->assertRedirect('/admin/users');
        $this->assertDatabaseMissing('users', ['id' => $secondAdmin->id]);
    }

    public function test_roles_matrix_system_role_guards_and_live_permission_effect(): void
    {
        app(RoleProvisioner::class)->ensure(Role::ADMIN);
        app(RoleProvisioner::class)->ensure(Role::CUSTOMER);

        $admin = $this->admin();
        $adminRole = Role::query()->where('name', Role::ADMIN)->firstOrFail();
        $customerRole = Role::query()->where('name', Role::CUSTOMER)->firstOrFail();

        // System roles cannot be modified or deleted.
        $this->actingAs($admin)->put('/admin/roles/'.$adminRole->id, [
            'name' => 'superadmin',
            'label' => 'Super',
            'permissions' => [],
        ])->assertSessionHasErrors('role');
        $this->actingAs($admin)->delete('/admin/roles/'.$adminRole->id)->assertSessionHasErrors('role');
        $this->actingAs($admin)->delete('/admin/roles/'.$customerRole->id)->assertSessionHasErrors('role');

        // Create role with admin.access + products.view.
        $permIds = Permission::query()->whereIn('name', ['admin.access', 'products.view'])->pluck('id')->all();
        $this->actingAs($admin)->post('/admin/roles', [
            'name' => 'catalog_reader',
            'label' => 'Catalog Reader',
            'description' => 'Read products only',
            'permissions' => $permIds,
        ])->assertSessionHasNoErrors();

        $role = Role::query()->where('name', 'catalog_reader')->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role);

        // Role grants products.view immediately, not products.manage.
        $this->actingAs($user)->get('/admin/products')->assertOk();
        $this->actingAs($user)->get('/admin/products/create')->assertForbidden();

        // Removing products.view denies immediately.
        $accessOnlyId = Permission::query()->where('name', 'admin.access')->pluck('id')->all();
        $this->actingAs($admin)->put('/admin/roles/'.$role->id, [
            'name' => 'catalog_reader',
            'label' => 'Catalog Reader',
            'permissions' => $accessOnlyId,
        ])->assertSessionHasNoErrors();

        $this->actingAs($user->fresh())->get('/admin/products')->assertForbidden();

        // Delete blocked while users assigned.
        $this->actingAs($admin)->delete('/admin/roles/'.$role->id)->assertSessionHasErrors('role');

        // Non-admin with roles.manage can view index but gets 403 on mutations.
        $mgrRole = $this->roleWithPermissions('role_viewer', ['admin.access', 'roles.manage']);
        $mgr = User::factory()->create();
        $mgr->roles()->attach($mgrRole);
        $this->actingAs($mgr)->get('/admin/roles')->assertOk();
        $this->actingAs($mgr)->get('/admin/roles/create')->assertForbidden();
        $this->actingAs($mgr)->post('/admin/roles', ['name' => 'evil', 'label' => 'Evil'])->assertForbidden();

        // Unassign user and delete succeeds.
        $user->roles()->detach($role);
        $this->actingAs($admin)->delete('/admin/roles/'.$role->id)->assertRedirect('/admin/roles');
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_activity_logs_dashboard_kpis_reports_and_admin_nav(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create();
        $customer->assignRole(Role::CUSTOMER);

        // Empty DB dashboard returns honest zeros.
        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.orders_total', 0)
                ->where('stats.net_revenue_all_time_cents', 0)
                ->where('stats.average_order_value_cents', 0));

        $cat = ProductCategory::factory()->create(['name' => 'Singles']);
        $p1 = Product::factory()->create(['category_id' => $cat->id, 'type' => ProductType::Single, 'stock_quantity' => 2, 'low_stock_threshold' => 5]);
        $p2 = Product::factory()->create(['type' => ProductType::Sealed, 'stock_quantity' => 0]);

        app(StoreSettingService::class)->set('inventory.low_stock_threshold', 3);

        // Paid order (10000 cents), partial refund order (5000 - 1500 = 3500 cents), cancelled order (ignored).
        $o1 = Order::factory()->create(['user_id' => $customer->id, 'status' => OrderStatus::Confirmed, 'placed_at' => now()]);
        Payment::factory()->create(['order_id' => $o1->id, 'status' => PaymentStatus::Paid, 'amount_cents' => 10000, 'refunded_amount_cents' => 0]);
        OrderItem::factory()->create(['order_id' => $o1->id, 'product_id' => $p1->id, 'product_name' => $p1->name, 'product_type' => ProductType::Single, 'quantity' => 2, 'unit_price_cents' => 5000, 'line_total_cents' => 10000]);

        $o2 = Order::factory()->create(['user_id' => $customer->id, 'status' => OrderStatus::Pending, 'placed_at' => now()->subDays(2)]);
        Payment::factory()->create(['order_id' => $o2->id, 'status' => PaymentStatus::PartiallyRefunded, 'amount_cents' => 5000, 'refunded_amount_cents' => 1500]);
        OrderItem::factory()->create(['order_id' => $o2->id, 'product_id' => null, 'product_name' => 'Deleted Booster', 'product_type' => ProductType::Sealed, 'quantity' => 1, 'unit_price_cents' => 5000, 'line_total_cents' => 5000]);

        $oCancelled = Order::factory()->create(['user_id' => $customer->id, 'status' => OrderStatus::Cancelled, 'placed_at' => now()]);
        Payment::factory()->create(['order_id' => $oCancelled->id, 'status' => PaymentStatus::Paid, 'amount_cents' => 99999, 'refunded_amount_cents' => 0]);

        // Dashboard KPIs match net revenue = 13500, paid_orders = 2, AOV = 6750.
        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.orders_total', 2)
                ->where('stats.orders_pending', 1)
                ->where('stats.orders_in_progress', 1)
                ->where('stats.net_revenue_all_time_cents', 13500)
                ->where('stats.average_order_value_cents', 6750)
                ->where('stats.products_low_stock', 1)
                ->where('stats.products_out_of_stock', 1));

        // Sales report (7 days, invalid fallback to 30).
        $this->actingAs($admin)->get('/admin/reports?section=sales&days=7')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('sales.days', 7)
                ->has('sales.series', 7)
                ->where('sales.totals.net_revenue_cents', 13500)
                ->where('sales.totals.orders_count', 2));

        $this->actingAs($admin)->get('/admin/reports?section=sales&days=999')
            ->assertInertia(fn (Assert $page) => $page->where('sales.days', 30));

        // Products report.
        $this->actingAs($admin)->get('/admin/reports?section=products')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.best_sellers', 2)
                ->where('products.best_sellers.0.quantity_sold', 2)
                ->has('products.sales_by_type', 2)
                ->has('products.sales_by_category', 2));

        // Inventory report.
        InventoryMovement::factory()->create([
            'product_id' => $p1->id,
            'type' => InventoryMovementType::Adjustment,
            'quantity_delta' => -1,
            'quantity_before' => 3,
            'quantity_after' => 2,
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->get('/admin/reports?section=inventory&type=adjustment')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('inventory.low_stock_products', 2)
                ->where('inventory.movements.total', 1));

        // Activity log viewer filters.
        ActivityLog::query()->create(['user_id' => $admin->id, 'event' => 'test.alpha', 'description' => 'Alpha entry', 'properties' => ['k' => 'v']]);
        ActivityLog::query()->create(['user_id' => $admin->id, 'event' => 'test.beta', 'description' => 'Beta entry']);

        $this->actingAs($admin)->get('/admin/activity-logs?event=test.alpha')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('logs.total', 1)
                ->where('logs.data.0.event', 'test.alpha'));

        // Permission check: customer 403; limited staff sees only permitted nav items.
        $this->actingAs($customer)->get('/admin/reports')->assertForbidden();
        $this->actingAs($customer)->get('/admin/activity-logs')->assertForbidden();

        $limitedRole = $this->roleWithPermissions('log_only', ['admin.access', 'activity.view']);
        $limited = User::factory()->create();
        $limited->roles()->attach($limitedRole);
        $this->actingAs($limited)->get('/admin/activity-logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('adminNav.0.items.0.href', '/admin/activity-logs')
                ->has('adminNav', 1));
        $this->actingAs($limited)->get('/admin/reports')->assertForbidden();

        // Ensure draft product isn't counted as low stock.
        Product::factory()->create(['status' => ProductStatus::Draft, 'stock_quantity' => 0]);
        $this->actingAs($admin)->get('/admin/reports?section=inventory')
            ->assertInertia(fn (Assert $page) => $page->has('inventory.low_stock_products', 2));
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
