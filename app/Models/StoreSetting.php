<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property string $type
 * @property string $group
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['key', 'value', 'type', 'group'])]
class StoreSetting extends Model
{
    public const TYPE_STRING = 'string';

    public const TYPE_BOOL = 'bool';

    public const TYPE_INT = 'int';

    public const TYPE_JSON = 'json';

    public function typedValue(): mixed
    {
        return match ($this->type) {
            self::TYPE_BOOL => filter_var($this->value, FILTER_VALIDATE_BOOL),
            self::TYPE_INT => (int) $this->value,
            self::TYPE_JSON => $this->value === null ? null : json_decode($this->value, true),
            default => $this->value,
        };
    }
}
