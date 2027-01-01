<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum ProductStatus: string
{
    use HasEnumOptions;

    case Draft = 'draft';
    case Active = 'active';
    case PreRelease = 'pre-release';
    case PendingPurchase = 'pending_purchase';
    case Archived = 'archived';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $value): string => $value->value, self::cases());
    }

    /** @return list<string> */
    public static function publicValues(): array
    {
        return [self::Active->value, self::PreRelease->value];
    }

    public function isPurchasable(): bool
    {
        return $this === self::Active || $this === self::PreRelease;
    }
}
