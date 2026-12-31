<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum SealedType: string
{
    use HasEnumOptions;

    case BoosterBox = 'booster_box';
    case BoosterPack = 'booster_pack';
    case Tin = 'tin';
    case StructureDeck = 'structure_deck';
    case SpecialEdition = 'special_edition';
    case Other = 'other';
}
