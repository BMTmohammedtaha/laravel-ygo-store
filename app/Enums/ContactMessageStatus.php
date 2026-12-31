<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum ContactMessageStatus: string
{
    use HasEnumOptions;

    case New = 'new';
    case Read = 'read';
    case Replied = 'replied';
}
