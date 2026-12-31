<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum DeckZone: string
{
    use HasEnumOptions;

    case Main = 'main';
    case Extra = 'extra';
    case Side = 'side';
}
