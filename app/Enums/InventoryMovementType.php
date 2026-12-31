<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum InventoryMovementType: string
{
    use HasEnumOptions;

    case Initial = 'initial';
    case Purchase = 'purchase';
    case Import = 'import';
    case Sale = 'sale';
    case Return = 'return';
    case Cancellation = 'cancellation';
    case Adjustment = 'adjustment';
    case Damage = 'damage';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $value): string => $value->value, self::cases());
    }
}
