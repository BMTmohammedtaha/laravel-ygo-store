<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum CouponType: string
{
    use HasEnumOptions;

    case Fixed = 'fixed';
    case Percentage = 'percentage';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
