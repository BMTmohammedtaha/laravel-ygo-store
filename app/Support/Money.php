<?php

namespace App\Support;

use App\Services\Content\StoreSettingService;
use InvalidArgumentException;
use NumberFormatter;
use Throwable;

final class Money
{
    public static function roundDiv(int $numerator, int $denominator): int
    {
        if ($denominator <= 0) {
            throw new InvalidArgumentException('Denominator must be greater than zero.');
        }

        if ($numerator < 0) {
            return -intdiv((-2 * $numerator) + $denominator, $denominator * 2);
        }

        return intdiv(($numerator * 2) + $denominator, $denominator * 2);
    }

    public static function parseToCents(string|int|float $value): int
    {
        if (is_int($value)) {
            return $value * 100;
        }

        $string = is_float($value) ? number_format($value, 2, '.', '') : trim($value);

        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $string)) {
            throw new InvalidArgumentException('Invalid money amount.');
        }

        $parts = explode('.', $string, 2);
        $major = (int) $parts[0];
        $minor = str_pad($parts[1] ?? '', 2, '0');

        return ($major * 100) + (int) $minor;
    }

    public static function toMajor(int $cents): string
    {
        $negative = $cents < 0;
        $absolute = abs($cents);
        $major = intdiv($absolute, 100);
        $minor = $absolute % 100;

        return ($negative ? '-' : '').$major.'.'.str_pad((string) $minor, 2, '0', STR_PAD_LEFT);
    }

    public static function percentToBps(string|int|float $value): int
    {
        $string = is_float($value) ? number_format($value, 2, '.', '') : trim((string) $value);

        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $string)) {
            throw new InvalidArgumentException('Invalid percentage value.');
        }

        $parts = explode('.', $string, 2);
        $whole = (int) $parts[0];
        $fraction = (int) str_pad($parts[1] ?? '', 2, '0');
        $bps = ($whole * 100) + $fraction;

        if ($bps > 10000) {
            throw new InvalidArgumentException('Percentage must not exceed 100.');
        }

        return $bps;
    }

    public static function bpsToPercent(int $bps): string
    {
        $negative = $bps < 0;
        $absolute = abs($bps);
        $whole = intdiv($absolute, 100);
        $fraction = $absolute % 100;

        return ($negative ? '-' : '').$whole.'.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
    }

    public static function format(int $cents, ?string $currency = null, ?string $locale = null): string
    {
        $currency = $currency ?? (string) self::setting('currency.code', 'DZD');
        if (strtoupper($currency) === 'USD') {
            $currency = (string) self::setting('currency.code', 'DZD');
        }
        $locale = $locale ?? match (app()->getLocale()) {
            'en' => 'en_DZ',
            'fr' => 'fr_DZ',
            'ar' => 'ar_DZ',
            default => (string) self::setting('currency.locale', 'fr_DZ'),
        };

        if (class_exists(NumberFormatter::class)) {
            $formatter = new NumberFormatter($locale, NumberFormatter::CURRENCY);
            $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 0);
            $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 2);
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

        $number = number_format((float) $major, 0, '.', ',')
            .($minor === 0 ? '' : '.'.str_pad((string) $minor, 2, '0', STR_PAD_LEFT));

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
