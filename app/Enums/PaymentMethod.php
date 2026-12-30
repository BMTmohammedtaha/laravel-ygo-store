<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Manual = 'manual';
    case CashOnDelivery = 'cash_on_delivery';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $value): string => $value->value, self::cases());
    }
}
