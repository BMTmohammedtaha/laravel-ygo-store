<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum CouponScope: string
{
    use HasEnumOptions;

    case All = 'all';
    case Products = 'products';
    case Categories = 'categories';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
