<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Services\Content\StoreSettingService;
use App\Support\Money;
use Database\Seeders\StoreSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class StoreSettingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_defaults_when_no_rows_exist(): void
    {
        $service = app(StoreSettingService::class);

        $this->assertSame((string) config('app.name'), $service->get('store.name'));
        $this->assertSame('DZD', $service->get('currency.code'));
        $this->assertSame('DA', $service->get('currency.symbol'));
        $this->assertFalse($service->get('tax.enabled'));
        $this->assertSame(0, $service->get('tax.rate_bps'));
        $this->assertSame(3, $service->get('inventory.low_stock_threshold'));
        $this->assertSame(48, $service->get('orders.unpaid_expiry_hours'));
        $this->assertSame(['manual', 'cash_on_delivery'], $service->get('payments.enabled_methods'));
        $this->assertSame('fallback', $service->get('unknown.key', 'fallback'));
    }

    public function test_casts_stored_values_by_type(): void
    {
        StoreSetting::query()->create([
            'key' => 'tax.enabled',
            'value' => '1',
            'type' => 'bool',
            'group' => 'tax',
        ]);
        StoreSetting::query()->create([
            'key' => 'tax.rate_bps',
            'value' => '825',
            'type' => 'int',
            'group' => 'tax',
        ]);
        StoreSetting::query()->create([
            'key' => 'payments.enabled_methods',
            'value' => json_encode(['manual'], JSON_THROW_ON_ERROR),
            'type' => 'json',
            'group' => 'payments',
        ]);

        $service = app(StoreSettingService::class);

        $this->assertTrue($service->get('tax.enabled'));
        $this->assertSame(825, $service->get('tax.rate_bps'));
        $this->assertSame(['manual'], $service->get('payments.enabled_methods'));
    }

    public function test_set_persists_and_flushes_cache(): void
    {
        $service = app(StoreSettingService::class);

        $this->assertSame('DZD', $service->get('currency.code'));

        $service->set('currency.code', 'EUR');

        $this->assertSame('EUR', $service->get('currency.code'));
        $this->assertDatabaseHas('store_settings', [
            'key' => 'currency.code',
            'value' => 'EUR',
            'type' => 'string',
            'group' => 'currency',
        ]);
    }

    public function test_set_many_persists_all_values_and_flushes_cache_once(): void
    {
        $service = app(StoreSettingService::class);

        Cache::partialMock();
        Cache::shouldReceive('forget')
            ->times(3)
            ->withArgs(fn (string $key): bool => in_array($key, [StoreSettingService::CACHE_KEY, 'storefront.navigation', 'storefront.homepage'], true))
            ->andReturnTrue();

        $service->setMany([
            'currency.code' => 'EUR',
            'currency.symbol' => '€',
            'tax.enabled' => true,
        ]);

        $this->assertDatabaseHas('store_settings', ['key' => 'currency.code', 'value' => 'EUR']);
        $this->assertDatabaseHas('store_settings', ['key' => 'currency.symbol', 'value' => '€']);
        $this->assertDatabaseHas('store_settings', ['key' => 'tax.enabled', 'value' => '1']);
    }

    public function test_all_is_cached_until_flushed(): void
    {
        $service = app(StoreSettingService::class);

        $this->assertSame('DZD', $service->get('currency.code'));

        StoreSetting::query()->updateOrCreate(['key' => 'currency.code'], [
            'value' => 'EUR',
            'type' => 'string',
            'group' => 'currency',
        ]);

        $this->assertSame('DZD', $service->get('currency.code'));

        $service->flush();

        $this->assertSame('EUR', $service->get('currency.code'));
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(StoreSettingSeeder::class);

        $count = StoreSetting::query()->count();

        $this->seed(StoreSettingSeeder::class);

        $this->assertSame($count, StoreSetting::query()->count());
        $this->assertSame('DZD', app(StoreSettingService::class)->get('currency.code'));
    }

    public function test_money_formats_integer_cents(): void
    {
        $this->assertSame('0 DA', Money::format(0));
        $this->assertSame('123,45 DA', Money::format(12345));
        $this->assertSame("12\u{202F}345\u{202F}678,9 DA", Money::format(1234567890));
        $this->assertSame('-123,45 DA', Money::format(-12345));
        $this->assertSame('€12.5', Money::format(1250, 'EUR', 'en_US'));
    }

    public function test_money_uses_store_currency_settings(): void
    {
        app(StoreSettingService::class)->set('currency.code', 'EUR');
        app(StoreSettingService::class)->set('currency.locale', 'en_US');

        $this->assertSame('€12.5', Money::format(1250));
    }
}
