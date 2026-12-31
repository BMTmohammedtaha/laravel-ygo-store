<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum AccessoryType: string
{
    use HasEnumOptions;

    case Playmat = 'playmat';
    case Sleeves = 'sleeves';
    case DeckBox = 'deck_box';
    case Binder = 'binder';
    case Dice = 'dice';
    case Other = 'other';
}
