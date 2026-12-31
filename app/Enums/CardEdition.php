<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum CardEdition: string
{
    use HasEnumOptions;

    case FirstEdition = 'first_edition';
    case Unlimited = 'unlimited';
    case Limited = 'limited';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $value): string => $value->value, self::cases());
    }
}
