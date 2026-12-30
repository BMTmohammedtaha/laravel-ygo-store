<?php

namespace App\Support;

use App\Services\Content\StoreSettingService;
use NumberFormatter;
use Throwable;

final class Money
{
    public static function format(int $cents, ?string $currency = null, ?string $locale = null): string
    {
        $currency = $currency ?? (string) self::setting('currency.code', 'USD');
        $locale = $locale ?? (string) self::setting('currency.locale', 'en_US');

        if (class_exists(NumberFormatter::class)) {
            $formatter = new NumberFormatter($locale, NumberFormatter::CURRENCY);
            $formatted = $formatter->formatCurrency($cents / 100, $currency);

            if ($formatted !== false) {
                return $formatted;
            }
        }

        return self::fallbackFormat($cents, $currency);
    }

    private static function fallbackFormat(int $cents, string $currency): string
    {
        $negative = $cents < 0;
        $absolute = abs($cents);
        $major = intdiv($absolute, 100);
        $minor = $absolute % 100;

        $symbol = $currency;

        if ($currency === (string) self::setting('currency.code', '')) {
            $symbol = (string) self::setting('currency.symbol', $currency);
        }

        $number = number_format((float) $major, 0, '.', ',').'.'.str_pad((string) $minor, 2, '0', STR_PAD_LEFT);

        return ($negative ? '-' : '').$symbol.$number;
    }

    private static function setting(string $key, mixed $default): mixed
    {
        try {
            return app(StoreSettingService::class)->get($key, $default);
        } catch (Throwable) {
            return $default;
        }
    }
}
