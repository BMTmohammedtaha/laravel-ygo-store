<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\CustomerAccountStatusChanged;
use App\Services\Auth\RoleProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_index_excludes_staff_and_supports_filters(): void
    {
        $admin = $this->admin();
        $staffRole = $this->roleWithPermissions('viewer', ['admin.access', 'customers.view']);
        $staff = User::factory()->create(['name' => 'Staff Person']);
        $staff->roles()->attach($staffRole);

        $activeCustomer = User::factory()->create(['name' => 'Alice Duelist', 'is_active' => true]);
        $activeCustomer->assignRole(Role::CUSTOMER);

        $inactiveCustomer = User::factory()->create(['name' => 'Bob Inactive', 'is_active' => false]);
        $inactiveCustomer->assignRole(Role::CUSTOMER);

        $this->actingAs($admin)
            ->get('/admin/customers')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/customers/index')
                ->where('customers.total', 2));

        $this->actingAs($admin)
            ->get('/admin/customers?status=inactive')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.total', 1)
                ->where('customers.data.0.id', $inactiveCustomer->id));

        $this->actingAs($admin)
            ->get('/admin/customers?search=Alice')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.total', 1)
                ->where('customers.data.0.id', $activeCustomer->id));

        // Staff/admin targets return 404 on show and status update.
        $this->actingAs($admin)->get('/admin/customers/'.$staff->id)->assertNotFound();
        $this->actingAs($admin)->patch('/admin/customers/'.$staff->id.'/status', ['is_active' => false])->assertNotFound();

        // Dashboard customer count matches same "no admin.access" rule.
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.customers_total', 2));
    }

    public function test_customer_show_and_status_toggle_log_and_notify(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $customer = User::factory()->create(['is_active' => true]);
        $customer->assignRole(Role::CUSTOMER);

        Address::factory()->create(['user_id' => $customer->id]);
        Order::factory()->create([
            'user_id' => $customer->id,
            'status' => OrderStatus::Confirmed,
            'grand_total_cents' => 2500,
            'placed_at' => now(),
        ]);
        Order::factory()->create([
            'user_id' => $customer->id,
            'status' => OrderStatus::Cancelled,
            'grand_total_cents' => 9999,
            'placed_at' => now(),
        ]);
        Order::factory()->create([
            'user_id' => $customer->id,
            'status' => OrderStatus::Refunded,
            'grand_total_cents' => 5000,
            'placed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/customers/'.$customer->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/customers/show')
                ->where('customer.orders_count', 3)
                ->where('customer.orders_value_cents', 2500)
                ->has('customer.addresses', 1)
                ->has('customer.recent_orders', 3));

        $this->actingAs($admin)
            ->patch('/admin/customers/'.$customer->id.'/status', ['is_active' => 'invalid'])
            ->assertSessionHasErrors('is_active');

        $this->actingAs($admin)
            ->patch('/admin/customers/'.$customer->id.'/status', ['is_active' => false])
            ->assertSessionHasNoErrors();

        $this->assertFalse($customer->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', [
            'event' => 'customer.status_changed',
            'subject_id' => $customer->id,
        ]);
        Notification::assertSentTo(
            $customer,
            CustomerAccountStatusChanged::class,
            fn (CustomerAccountStatusChanged $n): bool => $n->isActive === false,
        );
    }

    public function test_customer_route_permissions(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole(Role::CUSTOMER);

        $this->get('/admin/customers')->assertRedirect('/login');
        $this->actingAs($customer)->get('/admin/customers')->assertForbidden();

        $viewRole = $this->roleWithPermissions('cust_viewer', ['admin.access', 'customers.view']);
        $viewer = User::factory()->create();
        $viewer->roles()->attach($viewRole);

        $this->actingAs($viewer)->get('/admin/customers')->assertOk();
        $this->actingAs($viewer)->get('/admin/customers/'.$customer->id)->assertOk();
        $this->actingAs($viewer)->patch('/admin/customers/'.$customer->id.'/status', ['is_active' => false])->assertForbidden();

        $manageRole = $this->roleWithPermissions('cust_manager', ['admin.access', 'customers.manage']);
        $manager = User::factory()->create();
        $manager->roles()->attach($manageRole);

        $this->actingAs($manager)->patch('/admin/customers/'.$customer->id.'/status', ['is_active' => false])->assertSessionHasNoErrors();
        $this->assertFalse($customer->fresh()->is_active);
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
        $admin = Role::query()->where('name', Role::ADMIN)->first();
        if ($admin === null) {
            app(RoleProvisioner::class)->ensure(Role::ADMIN);
        }

        $role = Role::query()->create(['name' => $name, 'label' => ucfirst($name), 'is_system' => false]);
        $ids = Permission::query()->whereIn('name', $permissionNames)->pluck('id')->all();
        $role->permissions()->sync($ids);

        return $role;
    }
}
