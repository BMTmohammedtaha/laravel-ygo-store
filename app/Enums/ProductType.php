<?php

namespace App\Enums;

enum ProductType: string
{
    case Single = 'single';
    case Deck = 'deck';
    case Set = 'set';
    case Sealed = 'sealed';
    case Lot = 'lot';
    case Accessory = 'accessory';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $value): string => $value->value, self::cases());
    }
}
