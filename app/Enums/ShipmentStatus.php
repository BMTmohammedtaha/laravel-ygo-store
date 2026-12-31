<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum ShipmentStatus: string
{
    use HasEnumOptions;

    case Pending = 'pending';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Returned = 'returned';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
