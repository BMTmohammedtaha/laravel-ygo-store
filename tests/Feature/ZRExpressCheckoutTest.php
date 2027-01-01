<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Address;
use App\Models\Baladiya;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\Wilaya;
use App\Services\Shipping\ZRExpressCredentials;
use App\Services\Shipping\ZRExpressShippingQuotes;
use App\Services\Shipping\ZRExpressTerritorySync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ZRExpressCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const TENANT_ID = '11111111-1111-1111-1111-111111111111';

    private const WILAYA_TERRITORY_ID = '22222222-2222-2222-2222-222222222222';

    private const COMMUNE_TERRITORY_ID = '33333333-3333-3333-3333-333333333333';

    private const REMOTE_PARENT_TERRITORY_ID = '44444444-4444-4444-4444-444444444444';

    private const RATE_URL = 'https://api.zrexpress.app/api/v1/delivery-pricing/rates/';

    private function configureZr(): void
    {
        app(ZRExpressCredentials::class)->save([
            'api_key' => 'test-api-key',
            'tenant_id' => self::TENANT_ID,
        ]);
    }

    private function zrMethod(): ShippingMethod
    {
        return ShippingMethod::factory()->create([
            'name' => 'ZR Express Home Delivery',
            'code' => 'zr-express',
            'rate_cents' => 0,
            'free_over_cents' => null,
            'is_active' => true,
            'sort_order' => 3,
        ]);
    }

    private function cartFor(User $user): Cart
    {
        $product = Product::factory()->create([
            'price_cents' => 1000,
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

    private function location(
        ?string $wilayaTerritoryId = self::WILAYA_TERRITORY_ID,
        ?string $communeTerritoryId = self::COMMUNE_TERRITORY_ID,
        ?string $parentTerritoryId = null,
    ): array {
        $sequence = Wilaya::query()->count() + 16;
        $wilayaCode = str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
        $wilaya = Wilaya::query()->create([
            'code' => $wilayaCode,
            'name_fr' => 'Alger '.$sequence,
            'zr_territory_id' => $wilayaTerritoryId,
        ]);
        $baladiya = Baladiya::query()->create([
            'code' => $wilayaCode.'0001',
            'wilaya_id' => $wilaya->id,
            'name_fr' => 'Test Commune '.$sequence,
            'name_ar' => 'تجربة',
            'zr_territory_id' => $communeTerritoryId,
            'zr_parent_territory_id' => $parentTerritoryId,
        ]);

        return [$wilaya, $baladiya];
    }

    private function ratePayload(float $homePrice): array
    {
        return [
            'toTerritoryId' => self::COMMUNE_TERRITORY_ID,
            'toTerritoryName' => 'Test Commune',
            'toTerritoryLevel' => 'commune',
            'deliveryPrices' => [
                ['deliveryType' => 'home', 'price' => $homePrice],
                ['deliveryType' => 'pickup-point', 'price' => 500.00],
            ],
        ];
    }

    public function test_quote_falls_back_to_mapped_wilaya_rate_and_activates_for_selected_destination(): void
    {
        $this->configureZr();
        Http::fake([
            self::RATE_URL.self::COMMUNE_TERRITORY_ID => Http::response(['message' => 'Not found'], 404),
            self::RATE_URL.self::WILAYA_TERRITORY_ID => Http::response($this->ratePayload(800.00)),
        ]);
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $this->cartFor($user);
        $method = $this->zrMethod();
        [, $baladiya] = $this->location();

        $redirect = route('checkout.show', [
            'shipping_method_id' => $method->id,
            'baladiya_id' => $baladiya->id,
        ]);

        $response = $this->actingAs($user)->post('/checkout/zr-express-quote', [
            'shipping_method_id' => $method->id,
            'shipping_address_id' => null,
            'baladiya_id' => $baladiya->id,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect($redirect);

        $quote = session('zr_express.shipping_quote');
        $this->assertIsArray($quote);
        $this->assertSame(80000, $quote['amount_cents']);
        $this->assertSame($baladiya->id, $quote['baladiya_id']);

        Http::assertSent(function (ClientRequest $request): bool {
            return str_starts_with($request->url(), self::RATE_URL)
                && $request->hasHeader('X-Api-Key', 'test-api-key')
                && $request->hasHeader('X-Tenant', self::TENANT_ID);
        });

        $this->actingAs($user)->get($redirect)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('storefront/checkout')
                ->where('quote.shipping_total_cents', 80000)
                ->where('quote.grand_total_cents', 81000)
                ->where('zrExpressQuote.id', $quote['id'])
                ->where('zrExpressQuote.baladiya_id', $baladiya->id));
    }

    public function test_quote_uses_provider_parent_when_local_wilaya_is_not_mapped(): void
    {
        $this->configureZr();
        Http::fake([
            self::RATE_URL.self::COMMUNE_TERRITORY_ID => Http::response(['message' => 'Not found'], 404),
            self::RATE_URL.self::REMOTE_PARENT_TERRITORY_ID => Http::response($this->ratePayload(650.00)),
        ]);
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $cart = $this->cartFor($user);
        $method = $this->zrMethod();
        [, $baladiya] = $this->location(null, self::COMMUNE_TERRITORY_ID, self::REMOTE_PARENT_TERRITORY_ID);

        $quote = app(ZRExpressShippingQuotes::class)->create($user, $cart, $method, $baladiya);

        $this->assertSame(65000, $quote['amount_cents']);
    }

    public function test_quote_prefers_direct_commune_rate_when_available(): void
    {
        $this->configureZr();
        Http::fake([
            self::RATE_URL.self::COMMUNE_TERRITORY_ID => Http::response($this->ratePayload(500.00)),
            self::RATE_URL.self::WILAYA_TERRITORY_ID => Http::response($this->ratePayload(800.00)),
        ]);
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $cart = $this->cartFor($user);
        $method = $this->zrMethod();
        [, $baladiya] = $this->location();

        $quote = app(ZRExpressShippingQuotes::class)->create($user, $cart, $method, $baladiya);

        $this->assertSame(50000, $quote['amount_cents']);
        Http::assertSentCount(1);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === self::RATE_URL.self::COMMUNE_TERRITORY_ID);
    }

    public function test_quote_rejects_unmapped_destination_without_contacting_provider(): void
    {
        $this->configureZr();
        Http::fake();
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $cart = $this->cartFor($user);
        $method = $this->zrMethod();
        [, $unmapped] = $this->location(null, null, null);

        try {
            app(ZRExpressShippingQuotes::class)->create($user, $cart, $method, $unmapped);
            $this->fail('Expected unmapped destination validation exception.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'ZR Express does not have a mapped destination for this commune yet.',
                $exception->errors()['shipping.baladiya_id'][0] ?? null,
            );
        }

        Http::assertNothingSent();
    }

    public function test_quote_rejects_unavailable_destination_and_clears_previous_quote(): void
    {
        $this->configureZr();
        Http::fake([
            self::RATE_URL.self::COMMUNE_TERRITORY_ID => Http::response(['message' => 'Not found'], 404),
            self::RATE_URL.self::WILAYA_TERRITORY_ID => Http::response(['message' => 'Not found'], 404),
        ]);
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $cart = $this->cartFor($user);
        $method = $this->zrMethod();
        [, $mapped] = $this->location();
        session()->put('zr_express.shipping_quote', ['id' => 'stale']);

        try {
            app(ZRExpressShippingQuotes::class)->create($user, $cart, $method, $mapped);
            $this->fail('Expected unavailable rate validation exception.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'ZR Express does not offer a rate for this destination.',
                $exception->errors()['shipping_method_id'][0] ?? null,
            );
        }

        $this->assertNull(session('zr_express.shipping_quote'));
    }

    public function test_quote_rejects_rate_without_valid_home_delivery_price(): void
    {
        $this->configureZr();
        $payload = $this->ratePayload(800.00);
        $payload['deliveryPrices'] = [['deliveryType' => 'pickup-point', 'price' => 500.00]];
        Http::fake([
            self::RATE_URL.self::COMMUNE_TERRITORY_ID => Http::response($payload),
            self::RATE_URL.self::WILAYA_TERRITORY_ID => Http::response($payload),
        ]);
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $cart = $this->cartFor($user);
        $method = $this->zrMethod();
        [, $baladiya] = $this->location();

        try {
            app(ZRExpressShippingQuotes::class)->create($user, $cart, $method, $baladiya);
            $this->fail('Expected missing home-delivery rate validation exception.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'ZR Express has no valid home-delivery rate for this destination.',
                $exception->errors()['shipping_method_id'][0] ?? null,
            );
        }
    }

    public function test_checkout_does_not_activate_quote_for_another_destination(): void
    {
        $this->configureZr();
        Http::fake([
            self::RATE_URL.self::COMMUNE_TERRITORY_ID => Http::response($this->ratePayload(800.00)),
        ]);
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $cart = $this->cartFor($user);
        $method = $this->zrMethod();
        [$wilaya, $baladiya] = $this->location();
        $other = Baladiya::query()->create([
            'code' => '160002',
            'wilaya_id' => $wilaya->id,
            'name_fr' => 'Other Commune',
            'name_ar' => 'أخرى',
        ]);

        app(ZRExpressShippingQuotes::class)->create($user, $cart, $method, $baladiya);
        $quoteId = session('zr_express.shipping_quote.id');

        $this->actingAs($user)->get(route('checkout.show', [
            'shipping_method_id' => $method->id,
            'baladiya_id' => $baladiya->id,
        ]))->assertInertia(fn (Assert $page) => $page
            ->where('zrExpressQuote.id', $quoteId)
            ->where('quote.shipping_total_cents', 80000));

        $this->actingAs($user)->get(route('checkout.show', [
            'shipping_method_id' => $method->id,
            'baladiya_id' => $other->id,
        ]))->assertInertia(fn (Assert $page) => $page
            ->where('zrExpressQuote', null)
            ->where('quote.shipping_total_cents', 0));

        $this->actingAs($user)->get(route('checkout.show', [
            'shipping_method_id' => $method->id,
        ]))->assertInertia(fn (Assert $page) => $page
            ->where('zrExpressQuote', null)
            ->where('quote.shipping_total_cents', 0));
    }

    public function test_saved_address_quote_redirects_with_address_context(): void
    {
        $this->configureZr();
        Http::fake([
            self::RATE_URL.self::COMMUNE_TERRITORY_ID => Http::response($this->ratePayload(750.00)),
        ]);
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $this->cartFor($user);
        $method = $this->zrMethod();
        [, $baladiya] = $this->location();
        $address = Address::factory()->create([
            'user_id' => $user->id,
            'country' => 'DZ',
            'baladiya_id' => $baladiya->id,
            'is_default_shipping' => true,
        ]);

        $redirect = route('checkout.show', [
            'shipping_method_id' => $method->id,
            'shipping_address_id' => $address->id,
        ]);

        $this->actingAs($user)->post('/checkout/zr-express-quote', [
            'shipping_method_id' => $method->id,
            'shipping_address_id' => $address->id,
            'baladiya_id' => null,
        ])->assertSessionHasNoErrors()->assertRedirect($redirect);

        $this->actingAs($user)->get($redirect)
            ->assertInertia(fn (Assert $page) => $page
                ->where('zrExpressQuote.baladiya_id', $baladiya->id)
                ->where('quote.shipping_total_cents', 75000));
    }

    public function test_order_placement_uses_quote_for_shipping_destination(): void
    {
        Notification::fake();
        $this->configureZr();
        Http::fake([
            self::RATE_URL.self::COMMUNE_TERRITORY_ID => Http::response($this->ratePayload(800.00)),
        ]);
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $cart = $this->cartFor($user);
        $method = $this->zrMethod();
        [, $baladiya] = $this->location();
        app(ZRExpressShippingQuotes::class)->create($user, $cart, $method, $baladiya);

        $response = $this->actingAs($user)->post('/checkout', [
            'shipping_method_id' => $method->id,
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
        $this->assertSame(80000, $order->shipping_total_cents);
        $this->assertSame(81000, $order->grand_total_cents);
        $this->assertSame($method->id, $order->shipping_method_id);
        $this->assertSame($method->name, $order->shipping_method_name);
    }

    public function test_order_placement_rejects_quote_for_another_destination(): void
    {
        Notification::fake();
        $this->configureZr();
        Http::fake([
            self::RATE_URL.self::COMMUNE_TERRITORY_ID => Http::response($this->ratePayload(800.00)),
        ]);
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $cart = $this->cartFor($user);
        $method = $this->zrMethod();
        [$wilaya, $baladiya] = $this->location();
        $other = Baladiya::query()->create([
            'code' => '160002',
            'wilaya_id' => $wilaya->id,
            'name_fr' => 'Other Commune',
            'name_ar' => 'أخرى',
        ]);
        app(ZRExpressShippingQuotes::class)->create($user, $cart, $method, $baladiya);

        $response = $this->actingAs($user)->post('/checkout', [
            'shipping_method_id' => $method->id,
            'payment_method' => 'manual',
            'billing_same_as_shipping' => true,
            'shipping' => [
                'first_name' => 'Test',
                'last_name' => 'Buyer',
                'line_1' => '1 Main St',
                'baladiya_id' => $other->id,
                'postal_code' => '16000',
                'country' => 'DZ',
            ],
        ]);

        $response->assertSessionHasErrors('shipping_method_id');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_territory_sync_matches_aliases_arabic_names_and_unique_fallbacks(): void
    {
        $this->configureZr();

        $remoteElMeghaier = 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa';
        $remoteElMenia = 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb';
        $remoteBatna = 'cccccccc-cccc-cccc-cccc-cccccccccccc';
        $remoteFenoughil = 'dddddddd-dddd-dddd-dddd-dddddddddddd';
        $remoteBarika = 'eeeeeeee-eeee-eeee-eeee-eeeeeeeeeeee';
        $remoteBatnaCommune = 'ffffffff-ffff-ffff-ffff-ffffffffffff';

        Http::fake([
            'https://api.zrexpress.app/api/v1/territories/search' => Http::response([
                'items' => [
                    ['id' => $remoteElMeghaier, 'name' => 'El Meghaier', 'nameArabic' => 'المغير', 'level' => 'wilaya', 'parentId' => null],
                    ['id' => $remoteElMenia, 'name' => 'El Menia', 'nameArabic' => 'المنيعة', 'level' => 'wilaya', 'parentId' => null],
                    ['id' => $remoteBatna, 'name' => 'Batna', 'nameArabic' => 'باتنة', 'level' => 'wilaya', 'parentId' => null],
                    ['id' => $remoteFenoughil, 'name' => 'Fenoughil', 'nameArabic' => 'فنوغيل', 'level' => 'commune', 'parentId' => $remoteElMeghaier],
                    ['id' => $remoteBarika, 'name' => 'Barika', 'nameArabic' => 'بريكة', 'level' => 'commune', 'parentId' => $remoteBatna],
                    ['id' => $remoteBatnaCommune, 'name' => 'Batna', 'nameArabic' => 'باتنة', 'level' => 'commune', 'parentId' => $remoteBatna],
                ],
                'hasNext' => false,
            ]),
        ]);
        Http::preventStrayRequests();

        $elMghair = Wilaya::query()->create(['code' => '57', 'name_fr' => "El M'Ghair"]);
        $elMeniaa = Wilaya::query()->create(['code' => '58', 'name_fr' => 'El Meniaa']);
        $batna = Wilaya::query()->create(['code' => '05', 'name_fr' => 'Batna']);
        $barika = Wilaya::query()->create(['code' => '60', 'name_fr' => 'Barika', 'zr_territory_id' => self::WILAYA_TERRITORY_ID]);

        $fenoghil = Baladiya::query()->create([
            'code' => '570001',
            'wilaya_id' => $elMghair->id,
            'name_fr' => 'Fenoghil',
            'name_ar' => 'فنوغيل',
        ]);
        $barikaBaladiya = Baladiya::query()->create([
            'code' => '600001',
            'wilaya_id' => $barika->id,
            'name_fr' => 'Barika',
            'name_ar' => 'بريكة',
            'zr_territory_id' => self::WILAYA_TERRITORY_ID,
        ]);
        $batnaBaladiya = Baladiya::query()->create([
            'code' => '050001',
            'wilaya_id' => $batna->id,
            'name_fr' => 'Batna',
            'name_ar' => 'باتنة',
        ]);
        $unmatched = Baladiya::query()->create([
            'code' => '600002',
            'wilaya_id' => $barika->id,
            'name_fr' => 'Unknown Place',
            'name_ar' => 'مكان غير معروف',
        ]);

        $result = app(ZRExpressTerritorySync::class)->sync();

        $this->assertSame(['matched' => 3, 'unavailable' => 1], $result);
        $this->assertSame($remoteElMeghaier, $elMghair->fresh()->zr_territory_id);
        $this->assertSame($remoteElMenia, $elMeniaa->fresh()->zr_territory_id);
        $this->assertSame($remoteBatna, $batna->fresh()->zr_territory_id);
        $this->assertNull($barika->fresh()->zr_territory_id);

        $this->assertSame($remoteFenoughil, $fenoghil->fresh()->zr_territory_id);
        $this->assertSame($remoteElMeghaier, $fenoghil->fresh()->zr_parent_territory_id);
        $this->assertSame($remoteBarika, $barikaBaladiya->fresh()->zr_territory_id);
        $this->assertSame($remoteBatna, $barikaBaladiya->fresh()->zr_parent_territory_id);
        $this->assertSame($remoteBatnaCommune, $batnaBaladiya->fresh()->zr_territory_id);
        $this->assertSame($remoteBatna, $batnaBaladiya->fresh()->zr_parent_territory_id);
        $this->assertNull($unmatched->fresh()->zr_territory_id);
        $this->assertNull($unmatched->fresh()->zr_parent_territory_id);
    }
}
