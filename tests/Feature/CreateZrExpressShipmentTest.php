<?php

namespace Tests\Feature;

use App\Actions\Orders\CreateZrExpressShipment;
use App\Actions\Orders\SyncZrExpressShipment;
use App\Enums\AddressType;
use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Enums\ShipmentStatus;
use App\Models\Baladiya;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\Wilaya;
use App\Services\Auth\RoleProvisioner;
use App\Services\Orders\ShipmentService;
use App\Services\Shipping\ZRExpressCredentials;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class CreateZrExpressShipmentTest extends TestCase
{
    use RefreshDatabase;

    private const PARCEL_ID = '88888888-8888-8888-8888-888888888888';

    private const WILAYA_ID = '22222222-2222-2222-2222-222222222222';

    private const BALADIYA_ID = '33333333-3333-3333-3333-333333333333';

    private function configureZr(): void
    {
        app(ZRExpressCredentials::class)->save([
            'api_key' => 'test-api-key',
            'tenant_id' => '11111111-1111-1111-1111-111111111111',
        ]);
    }

    private function order(string $deliveryType = 'home_delivery'): Order
    {
        $user = User::factory()->create();
        $method = ShippingMethod::query()->firstOrCreate(
            ['code' => 'zr-express'],
            ['name' => 'ZR Express', 'rate_cents' => 500, 'is_active' => true],
        );
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'shipping_method_id' => $method->id,
            'shipping_method_name' => $method->name,
            'status' => OrderStatus::Processing,
            'currency' => 'DZD',
            'delivery_type' => $deliveryType,
            'grand_total_cents' => 510000,
        ]);
        OrderAddress::query()->create([
            'order_id' => $order->id,
            'type' => AddressType::Shipping,
            'first_name' => 'Amine',
            'last_name' => 'Buyer',
            'phone' => '0550123456',
            'line_1' => '12 Rue Didouche Mourad',
            'line_2' => null,
            'city' => 'Alger Centre',
            'state' => 'Alger',
            'postal_code' => '16000',
            'country' => 'DZ',
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_name' => 'Yu-Gi-Oh Cards',
            'sku' => 'YGO-1',
            'product_type' => ProductType::Accessory,
            'unit_price_cents' => 500000,
            'quantity' => 1,
            'line_total_cents' => 500000,
        ]);
        $wilaya = Wilaya::query()->firstOrCreate(
            ['zr_territory_id' => self::WILAYA_ID],
            ['code' => '16', 'name_fr' => 'Alger'],
        );
        Baladiya::query()->firstOrCreate(
            ['zr_territory_id' => self::BALADIYA_ID],
            [
                'code' => '16001',
                'wilaya_id' => $wilaya->id,
                'name_fr' => 'Alger Centre',
                'zr_parent_territory_id' => self::WILAYA_ID,
            ],
        );

        return $order;
    }

    private function fakeSuccessfulBooking(): void
    {
        Http::fake([
            'https://api.zrexpress.app/api/v1/parcels/search' => Http::response(['items' => []]),
            'https://api.zrexpress.app/api/v1/parcels' => Http::response(['id' => self::PARCEL_ID], 201),
            'https://api.zrexpress.app/api/v1/parcels/*' => Http::response([
                'id' => self::PARCEL_ID,
                'trackingNumber' => '16-ABC123-ZR',
                'state' => ['name' => 'commande_recue'],
            ]),
        ]);
        Http::preventStrayRequests();
    }

    public function test_home_order_booking_uses_snapshots_and_creates_one_pending_local_shipment(): void
    {
        $this->configureZr();
        $this->fakeSuccessfulBooking();
        $order = $this->order();

        $shipment = app(CreateZrExpressShipment::class)->handle($order, ['amount' => '5100.00']);

        $this->assertSame('ZR Express', $shipment->carrier);
        $this->assertSame('16-ABC123-ZR', $shipment->tracking_number);
        $this->assertSame('pending', $shipment->status->value);
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
        $this->assertDatabaseCount('shipments', 1);
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://api.zrexpress.app/api/v1/parcels'
            && $request['customer']['name'] === 'Amine Buyer'
            && $request['customer']['phone']['number1'] === '+213550123456'
            && $request['deliveryAddress']['cityTerritoryId'] === self::WILAYA_ID
            && $request['deliveryAddress']['districtTerritoryId'] === self::BALADIYA_ID
            && $request['deliveryAddress']['street'] === '12 Rue Didouche Mourad'
            && $request['deliveryType'] === 'home'
            && (float) $request['amount'] === 5100.0
            && $request['orderedProducts'][0]['stockType'] === 'none'
            && $request['externalId'] === $order->ulid);

        $repeated = app(CreateZrExpressShipment::class)->handle($order->fresh(), ['amount' => '1.00']);
        $this->assertSame($shipment->id, $repeated->id);
        Http::assertSentCount(3);
    }

    public function test_stopdesk_booking_uses_the_immutable_hub_snapshot(): void
    {
        $this->configureZr();
        $this->fakeSuccessfulBooking();
        $order = $this->order('stopdesk');
        $order->update(['zr_stopdesk_snapshot' => [
            'zr_hub_id' => '99999999-9999-9999-9999-999999999999',
            'wilaya_id' => $order->addresses()->firstOrFail()->type->value === 'shipping'
                ? Wilaya::query()->firstOrFail()->id
                : null,
            'baladiya_id' => Baladiya::query()->firstOrFail()->id,
        ]]);

        app(CreateZrExpressShipment::class)->handle($order, ['amount' => '5100.00']);

        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://api.zrexpress.app/api/v1/parcels'
            && $request['deliveryType'] === 'pickup-point'
            && $request['hubId'] === '99999999-9999-9999-9999-999999999999'
            && ! isset($request['deliveryAddress']['street']));
    }

    public function test_sync_maps_verified_provider_states_and_advances_order_workflow(): void
    {
        $this->configureZr();
        $order = $this->order();
        $shipment = Shipment::query()->create([
            'order_id' => $order->id,
            'carrier' => 'ZR Express',
            'tracking_number' => '16-ABC123-ZR',
            'status' => ShipmentStatus::Pending,
        ]);
        Http::fake([
            'https://api.zrexpress.app/api/v1/parcels/16-ABC123-ZR' => Http::response([
                'trackingNumber' => '16-ABC123-ZR',
                'state' => ['name' => 'OutForDelivery'],
            ]),
        ]);
        Http::preventStrayRequests();

        $updated = app(SyncZrExpressShipment::class)->handle($order, $shipment);

        $this->assertSame(ShipmentStatus::Shipped, $updated->status);
        $this->assertNotNull($updated->shipped_at);
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->shipped_at);
    }

    public function test_delivery_sync_sets_both_milestone_timestamps_and_delivers_order(): void
    {
        $this->configureZr();
        $order = $this->order();
        $shipment = Shipment::query()->create([
            'order_id' => $order->id,
            'carrier' => 'ZR Express',
            'tracking_number' => '16-ABC123-ZR',
            'status' => ShipmentStatus::Pending,
        ]);
        Http::fake([
            'https://api.zrexpress.app/api/v1/parcels/16-ABC123-ZR' => Http::response([
                'trackingNumber' => '16-ABC123-ZR',
                'state' => ['name' => 'livre'],
            ]),
        ]);
        Http::preventStrayRequests();

        $updated = app(SyncZrExpressShipment::class)->handle($order, $shipment);

        $this->assertSame(ShipmentStatus::Delivered, $updated->status);
        $this->assertNotNull($updated->shipped_at);
        $this->assertNotNull($updated->delivered_at);
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->shipped_at);
        $this->assertNotNull($order->fresh()->delivered_at);
    }

    public function test_unknown_provider_state_is_rejected_without_mutating_local_records(): void
    {
        $this->configureZr();
        $order = $this->order();
        $shipment = Shipment::query()->create([
            'order_id' => $order->id,
            'carrier' => 'ZR Express',
            'tracking_number' => '16-ABC123-ZR',
            'status' => ShipmentStatus::Pending,
        ]);
        Http::fake([
            'https://api.zrexpress.app/api/v1/parcels/16-ABC123-ZR' => Http::response([
                'trackingNumber' => '16-ABC123-ZR',
                'state' => ['name' => 'tenant_custom_unverified_state'],
            ]),
        ]);
        Http::preventStrayRequests();

        try {
            app(SyncZrExpressShipment::class)->handle($order, $shipment);
            $this->fail('Expected unrecognized provider state validation.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('unrecognized parcel state', $exception->errors()['shipment'][0]);
        }

        $this->assertSame(ShipmentStatus::Pending, $shipment->fresh()->status);
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }

    public function test_provider_regression_after_delivery_keeps_local_delivery_and_logs_safe_outcome(): void
    {
        $this->configureZr();
        $order = $this->order();
        $order->update(['status' => OrderStatus::Delivered, 'delivered_at' => now()]);
        $shipment = Shipment::query()->create([
            'order_id' => $order->id,
            'carrier' => 'ZR Express',
            'tracking_number' => '16-ABC123-ZR',
            'status' => ShipmentStatus::Delivered,
            'shipped_at' => now()->subDay(),
            'delivered_at' => now(),
        ]);
        Http::fake([
            'https://api.zrexpress.app/api/v1/parcels/16-ABC123-ZR' => Http::response([
                'trackingNumber' => '16-ABC123-ZR',
                'state' => ['name' => 'commande_recue'],
            ]),
        ]);
        Http::preventStrayRequests();

        app(SyncZrExpressShipment::class)->handle($order, $shipment);

        $this->assertSame(ShipmentStatus::Delivered, $shipment->fresh()->status);
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'event' => 'order.zr_express_sync_ignored',
            'subject_id' => $order->id,
        ]);
    }

    public function test_returned_status_keeps_original_shipment_milestone_timestamps(): void
    {
        $order = $this->order();
        $shippedAt = now()->subDays(2)->startOfSecond();
        $deliveredAt = now()->subDay()->startOfSecond();
        $shipment = Shipment::query()->create([
            'order_id' => $order->id,
            'carrier' => 'ZR Express',
            'tracking_number' => '16-ABC123-ZR',
            'status' => ShipmentStatus::Delivered,
            'shipped_at' => $shippedAt,
            'delivered_at' => $deliveredAt,
        ]);

        $updated = app(ShipmentService::class)->update($shipment, ['status' => ShipmentStatus::Returned->value]);

        $this->assertSame(ShipmentStatus::Returned, $updated->status);
        $this->assertTrue($updated->shipped_at->equalTo($shippedAt));
        $this->assertTrue($updated->delivered_at->equalTo($deliveredAt));
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }

    public function test_admin_order_manager_can_book_but_non_manager_cannot(): void
    {
        $this->configureZr();
        $this->fakeSuccessfulBooking();
        $order = $this->order();
        $adminRole = app(RoleProvisioner::class)->ensure(Role::ADMIN);
        $manager = User::factory()->create();
        $manager->assignRole($adminRole);

        $this->actingAs($manager)
            ->post(route('admin.orders.zr-express-booking', $order), ['amount' => '5100.00'])
            ->assertRedirect();
        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->id,
            'carrier' => 'ZR Express',
            'tracking_number' => '16-ABC123-ZR',
        ]);

        $nonManagerRole = Role::query()->create([
            'name' => 'orders-view-only',
            'label' => 'Orders view only',
            'is_system' => false,
        ]);
        $nonManagerRole->permissions()->sync(Permission::query()->where('name', 'admin.access')->pluck('id')->all());
        $nonManager = User::factory()->create();
        $nonManager->assignRole($nonManagerRole);
        $anotherOrder = $this->order();

        $this->actingAs($nonManager)
            ->post(route('admin.orders.zr-express-booking', $anotherOrder), ['amount' => '5100.00'])
            ->assertForbidden();
    }

    public function test_provider_acceptance_followed_by_tracking_failure_is_reconciled_before_retry(): void
    {
        $this->configureZr();
        $order = $this->order();
        Http::fake([
            'https://api.zrexpress.app/api/v1/parcels/search' => Http::sequence()
                ->push(['items' => []])
                ->push(['items' => [['id' => self::PARCEL_ID]]]),
            'https://api.zrexpress.app/api/v1/parcels' => Http::response(['id' => self::PARCEL_ID], 201),
            'https://api.zrexpress.app/api/v1/parcels/'.self::PARCEL_ID => Http::sequence()
                ->push(['detail' => 'provider internal details'], 503)
                ->push([
                    'id' => self::PARCEL_ID,
                    'trackingNumber' => '16-RECOVERED-ZR',
                    'state' => ['name' => 'commande_recue'],
                ]),
        ]);
        Http::preventStrayRequests();

        try {
            app(CreateZrExpressShipment::class)->handle($order, ['amount' => '5100.00']);
            $this->fail('Expected a recoverable provider response error.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Retry the booking action to reconcile', $exception->errors()['shipment'][0]);
            $this->assertStringNotContainsString('provider internal details', $exception->errors()['shipment'][0]);
        }

        $this->assertDatabaseCount('shipments', 0);
        $this->assertDatabaseHas('activity_logs', [
            'event' => 'order.zr_express_booking_recovery_required',
            'subject_id' => $order->id,
        ]);

        $shipment = app(CreateZrExpressShipment::class)->handle($order, ['amount' => '5100.00']);
        $this->assertSame('16-RECOVERED-ZR', $shipment->tracking_number);
        $this->assertDatabaseCount('shipments', 1);
        Http::assertSentCount(5);
    }

    public function test_local_persistence_failure_returns_tracking_reference_for_manual_recovery(): void
    {
        $this->configureZr();
        $this->fakeSuccessfulBooking();
        $order = $this->order();
        $shipmentService = \Mockery::mock(ShipmentService::class);
        $shipmentService->shouldReceive('create')->once()->andThrow(new RuntimeException('database unavailable'));
        $this->app->instance(ShipmentService::class, $shipmentService);

        try {
            app(CreateZrExpressShipment::class)->handle($order, ['amount' => '5100.00']);
            $this->fail('Expected local shipment persistence error.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('16-ABC123-ZR', $exception->errors()['shipment'][0]);
            $this->assertStringNotContainsString('database unavailable', $exception->errors()['shipment'][0]);
        }

        $this->assertDatabaseCount('shipments', 0);
        $this->assertDatabaseHas('activity_logs', [
            'event' => 'order.zr_express_booking_recovery_required',
            'subject_id' => $order->id,
        ]);
    }

    public function test_provider_rejection_does_not_create_local_shipment_or_expose_raw_details(): void
    {
        $this->configureZr();
        $order = $this->order();
        Http::fake([
            'https://api.zrexpress.app/api/v1/parcels/search' => Http::response(['items' => []]),
            'https://api.zrexpress.app/api/v1/parcels' => Http::response([
                'detail' => 'Private recipient address was rejected',
            ], 400),
        ]);
        Http::preventStrayRequests();

        try {
            app(CreateZrExpressShipment::class)->handle($order, ['amount' => '5100.00']);
            $this->fail('Expected provider rejection.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('rejected the parcel data', $exception->errors()['shipment'][0]);
            $this->assertStringNotContainsString('Private recipient', $exception->errors()['shipment'][0]);
        }

        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_non_zr_order_is_rejected_before_provider_request(): void
    {
        $order = $this->order();
        $order->shippingMethod->update(['code' => 'manual']);
        Http::fake();
        Http::preventStrayRequests();

        try {
            app(CreateZrExpressShipment::class)->handle($order, ['amount' => '5100.00']);
            $this->fail('Expected non-ZR order rejection.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('not placed with ZR Express', $exception->errors()['order'][0]);
        }

        Http::assertNothingSent();
    }

    public function test_missing_provider_credentials_are_reported_before_any_request(): void
    {
        $order = $this->order();
        Http::fake();
        Http::preventStrayRequests();

        try {
            app(CreateZrExpressShipment::class)->handle($order, ['amount' => '5100.00']);
            $this->fail('Expected missing credential validation.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('ZR Express is not configured', $exception->errors()['shipment'][0]);
        }

        Http::assertNothingSent();
    }

    public function test_sync_route_rejects_a_shipment_belonging_to_another_order(): void
    {
        $adminRole = app(RoleProvisioner::class)->ensure(Role::ADMIN);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        $order = $this->order();
        $otherOrder = $this->order();
        $shipment = Shipment::query()->create([
            'order_id' => $otherOrder->id,
            'carrier' => 'ZR Express',
            'tracking_number' => '16-OTHER-ZR',
            'status' => ShipmentStatus::Pending,
        ]);
        Http::fake();
        Http::preventStrayRequests();

        $this->actingAs($admin)
            ->post(route('admin.orders.shipments.zr-express-sync', [$order, $shipment]))
            ->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_sync_rejects_non_zr_shipments_and_missing_tracking_references(): void
    {
        $order = $this->order();
        $shipment = Shipment::query()->create([
            'order_id' => $order->id,
            'carrier' => 'Other Carrier',
            'tracking_number' => 'OTHER123',
            'status' => ShipmentStatus::Pending,
        ]);
        Http::fake();
        Http::preventStrayRequests();

        try {
            app(SyncZrExpressShipment::class)->handle($order, $shipment);
            $this->fail('Expected non-ZR shipment rejection.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Only ZR Express', $exception->errors()['shipment'][0]);
        }

        $shipment->update(['carrier' => 'ZR Express', 'tracking_number' => null]);
        try {
            app(SyncZrExpressShipment::class)->handle($order, $shipment);
            $this->fail('Expected missing tracking rejection.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('no tracking reference', $exception->errors()['shipment'][0]);
        }

        Http::assertNothingSent();
    }

    public function test_customer_tracking_remains_owner_scoped_and_read_only(): void
    {
        $this->configureZr();
        $order = $this->order();
        $shipment = Shipment::query()->create([
            'order_id' => $order->id,
            'carrier' => 'ZR Express',
            'tracking_number' => '16-ABC123-ZR',
            'status' => ShipmentStatus::Pending,
        ]);
        Http::fake([
            'https://api.zrexpress.app/api/v1/parcels/16-ABC123-ZR' => Http::response([
                'trackingNumber' => '16-ABC123-ZR',
                'state' => ['name' => 'OutForDelivery'],
                'situation' => ['name' => 'In progress'],
                'lastStateUpdateAt' => '2027-01-01T12:00:00+01:00',
            ]),
        ]);
        Http::preventStrayRequests();
        $owner = User::query()->findOrFail($order->user_id);

        $this->actingAs($owner)
            ->get(route('account.orders.shipments.tracking', [$order, $shipment]))
            ->assertOk()
            ->assertJsonPath('state', 'OutForDelivery');

        $this->assertSame(ShipmentStatus::Pending, $shipment->fresh()->status);
        $this->actingAs(User::factory()->create())
            ->get(route('account.orders.shipments.tracking', [$order, $shipment]))
            ->assertNotFound();
    }
}
