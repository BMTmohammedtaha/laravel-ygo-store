<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum CardAttribute: string
{
    use HasEnumOptions;

    case Light = 'light';
    case Dark = 'dark';
    case Earth = 'earth';
    case Water = 'water';
    case Fire = 'fire';
    case Wind = 'wind';
    case Divine = 'divine';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $value): string => $value->value, self::cases());
    }
}
