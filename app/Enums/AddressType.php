<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum AddressType: string
{
    use HasEnumOptions;

    case Shipping = 'shipping';
    case Billing = 'billing';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
