<?php

namespace Tests\Feature;

use App\Services\Shipping\ZRExpressClient;
use App\Services\Shipping\ZRExpressCredentials;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class ZRExpressShipmentClientTest extends TestCase
{
    use RefreshDatabase;

    private const PARCEL_ID = '88888888-8888-8888-8888-888888888888';

    private function configureZr(): void
    {
        app(ZRExpressCredentials::class)->save([
            'api_key' => 'test-api-key',
            'tenant_id' => '11111111-1111-1111-1111-111111111111',
        ]);
    }

    public function test_create_uses_documented_endpoint_and_reads_tracking_number_by_id(): void
    {
        $this->configureZr();
        Http::fake([
            'https://api.zrexpress.app/api/v1/parcels' => Http::response(['id' => self::PARCEL_ID], 201),
            'https://api.zrexpress.app/api/v1/parcels/*' => Http::response([
                'id' => self::PARCEL_ID,
                'trackingNumber' => '16-ABC123-ZR',
                'state' => ['name' => 'commande_recue'],
            ]),
        ]);
        Http::preventStrayRequests();

        $payload = [
            'externalId' => 'ORDER-ULID-123',
            'deliveryType' => 'home',
            'amount' => 5100,
        ];
        $result = app(ZRExpressClient::class)->createParcel($payload);

        $this->assertSame([
            'parcel_id' => self::PARCEL_ID,
            'tracking_number' => '16-ABC123-ZR',
        ], $result);
        Http::assertSentCount(2);
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://api.zrexpress.app/api/v1/parcels'
            && $request->hasHeader('X-Api-Key', 'test-api-key')
            && $request->hasHeader('X-Tenant', '11111111-1111-1111-1111-111111111111')
            && $request['externalId'] === 'ORDER-ULID-123'
            && $request['deliveryType'] === 'home');
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'GET'
            && $request->url() === 'https://api.zrexpress.app/api/v1/parcels/'.self::PARCEL_ID);
    }

    public function test_reconciliation_searches_by_exact_external_id_and_reads_found_tracking_number(): void
    {
        $this->configureZr();
        Http::fake([
            'https://api.zrexpress.app/api/v1/parcels/search' => Http::response([
                'items' => [['id' => self::PARCEL_ID]],
            ]),
            'https://api.zrexpress.app/api/v1/parcels/'.self::PARCEL_ID => Http::response([
                'id' => self::PARCEL_ID,
                'trackingNumber' => '16-FOUND-ZR',
                'state' => ['name' => 'commande_recue'],
            ]),
        ]);
        Http::preventStrayRequests();

        $result = app(ZRExpressClient::class)->findParcelByExternalId('ORDER-ULID-123');

        $this->assertSame([
            'parcel_id' => self::PARCEL_ID,
            'tracking_number' => '16-FOUND-ZR',
        ], $result);
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://api.zrexpress.app/api/v1/parcels/search'
            && $request['advancedFilter']['filters'][0]['field'] === 'externalId'
            && $request['advancedFilter']['filters'][0]['operator'] === 'eq'
            && $request['advancedFilter']['filters'][0]['value'] === 'ORDER-ULID-123');
    }

    public function test_provider_error_is_actionable_without_exposing_raw_response(): void
    {
        $this->configureZr();
        Http::fake(['https://api.zrexpress.app/api/v1/parcels' => Http::response([
            'detail' => 'Private address was invalid at 123 Main Street',
        ], 400)]);
        Http::preventStrayRequests();

        try {
            app(ZRExpressClient::class)->createParcel(['externalId' => 'ORDER-ULID-123']);
            $this->fail('Expected provider rejection.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('rejected the parcel data', $exception->getMessage());
            $this->assertStringNotContainsString('123 Main Street', $exception->getMessage());
        }
    }

    public function test_missing_credentials_fail_before_any_http_request(): void
    {
        Http::fake();
        Http::preventStrayRequests();

        try {
            app(ZRExpressClient::class)->findParcelByExternalId('ORDER-ULID-123');
            $this->fail('Expected missing credential validation.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('ZR Express is not configured', $exception->getMessage());
        }

        Http::assertNothingSent();
    }
}
