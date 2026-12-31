<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum ProductAvailability: string
{
    use HasEnumOptions;

    case InStock = 'in_stock';
    case LowStock = 'low_stock';
    case OutOfStock = 'out_of_stock';
}
