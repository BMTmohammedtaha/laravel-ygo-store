<?php

namespace App\Services\Content;

use App\Models\StoreSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StoreSettingService
{
    public const CACHE_KEY = 'store.settings.all';

    public const TYPE_STRING = 'string';

    public const TYPE_BOOL = 'bool';

    public const TYPE_INT = 'int';

    public const TYPE_JSON = 'json';

    /**
     * @return array<string, array{value: mixed, type: string, group: string}>
     */
    public function defaults(): array
    {
        $storeEmail = 'hello@example.com';

        return [
            'store.name' => ['value' => (string) config('app.name'), 'type' => self::TYPE_STRING, 'group' => 'general'],
            'store.email' => ['value' => $storeEmail, 'type' => self::TYPE_STRING, 'group' => 'general'],
            'store.phone' => ['value' => '', 'type' => self::TYPE_STRING, 'group' => 'general'],
            'store.address' => ['value' => '', 'type' => self::TYPE_STRING, 'group' => 'general'],
            'store.contact_recipient' => ['value' => $storeEmail, 'type' => self::TYPE_STRING, 'group' => 'general'],
            'store.default_locale' => ['value' => 'en', 'type' => self::TYPE_STRING, 'group' => 'general'],
            'currency.code' => ['value' => 'DZD', 'type' => self::TYPE_STRING, 'group' => 'currency'],
            'currency.symbol' => ['value' => 'DA', 'type' => self::TYPE_STRING, 'group' => 'currency'],
            'currency.locale' => ['value' => 'fr_DZ', 'type' => self::TYPE_STRING, 'group' => 'currency'],
            'tax.enabled' => ['value' => false, 'type' => self::TYPE_BOOL, 'group' => 'tax'],
            'tax.rate_bps' => ['value' => 0, 'type' => self::TYPE_INT, 'group' => 'tax'],
            'tax.prices_include_tax' => ['value' => false, 'type' => self::TYPE_BOOL, 'group' => 'tax'],
            'tax.apply_to_shipping' => ['value' => false, 'type' => self::TYPE_BOOL, 'group' => 'tax'],
            'inventory.low_stock_threshold' => ['value' => 3, 'type' => self::TYPE_INT, 'group' => 'general'],
            'orders.unpaid_expiry_hours' => ['value' => 48, 'type' => self::TYPE_INT, 'group' => 'general'],
            'checkout.require_account' => ['value' => true, 'type' => self::TYPE_BOOL, 'group' => 'checkout'],
            'notifications.admin_email' => ['value' => $storeEmail, 'type' => self::TYPE_STRING, 'group' => 'notifications'],
            'notifications.low_stock_enabled' => ['value' => true, 'type' => self::TYPE_BOOL, 'group' => 'notifications'],
            'payments.enabled_methods' => ['value' => ['manual', 'cash_on_delivery'], 'type' => self::TYPE_JSON, 'group' => 'payments'],
            'payments.manual.instructions' => ['value' => 'Bank transfer to the store account.', 'type' => self::TYPE_STRING, 'group' => 'payments'],
            'shipping.free_wilaya_ids' => ['value' => [], 'type' => self::TYPE_JSON, 'group' => 'shipping'],
            'shipping.store_wilaya_id' => ['value' => null, 'type' => self::TYPE_INT, 'group' => 'shipping'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        /** @var array<string, mixed> $settings */
        $settings = Cache::rememberForever(self::CACHE_KEY, function (): array {
            $values = [];

            foreach ($this->defaults() as $key => $definition) {
                $values[$key] = $definition['value'];
            }

            $rows = StoreSetting::query()->orderBy('id')->get();

            foreach ($rows as $row) {
                $values[$row->key] = $row->typedValue();
            }

            return $values;
        });

        return $settings;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $settings = $this->all();

        return array_key_exists($key, $settings) ? $settings[$key] : $default;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function setMany(array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                $this->persist($key, $value);
            }
        });

        $this->flush();
        app(StorefrontCache::class)->flushAll();
    }

    public function set(string $key, mixed $value, ?string $type = null, ?string $group = null): void
    {
        DB::transaction(function () use ($key, $value, $type, $group): void {
            $this->persist($key, $value, $type, $group);
        });

        $this->flush();
        app(StorefrontCache::class)->flushAll();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function persist(string $key, mixed $value, ?string $type = null, ?string $group = null): void
    {
        $existing = StoreSetting::query()->where('key', $key)->first();
        $definition = $this->defaults()[$key] ?? null;

        if ($type === null) {
            $type = $existing->type ?? (isset($definition) ? $definition['type'] : static::inferType($value));
        }

        if ($group === null) {
            $group = $existing->group ?? (isset($definition) ? $definition['group'] : 'general');
        }

        StoreSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => static::encodeValue($value, (string) $type),
                'type' => (string) $type,
                'group' => (string) $group,
            ],
        );
    }

    public static function inferType(mixed $value): string
    {
        return match (true) {
            is_bool($value) => self::TYPE_BOOL,
            is_int($value) => self::TYPE_INT,
            is_array($value) => self::TYPE_JSON,
            default => self::TYPE_STRING,
        };
    }

    public static function encodeValue(mixed $value, string $type): ?string
    {
        return match ($type) {
            'bool' => $value ? '1' : '0',
            'int' => $value === null ? null : (string) (int) $value,
            'json' => json_encode($value, JSON_THROW_ON_ERROR),
            default => $value === null ? null : (string) $value,
        };
    }

    public static function decodeValue(?string $raw, string $type): mixed
    {
        return match ($type) {
            'bool' => filter_var($raw, FILTER_VALIDATE_BOOL),
            'int' => $raw === null ? null : (int) $raw,
            'json' => $raw === null ? null : json_decode($raw, true),
            default => $raw,
        };
    }
}
