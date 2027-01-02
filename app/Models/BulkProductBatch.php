<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $status
 * @property list<array<string, mixed>> $rows
 * @property int $total_rows
 * @property int $created_rows
 * @property int $failed_rows
 * @property array<string, list<string>>|null $errors
 * @property list<array<string, mixed>>|null $created_products
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property-read User|null $user
 */
#[Fillable([
    'user_id', 'status', 'rows', 'total_rows', 'created_rows', 'failed_rows',
    'errors', 'created_products', 'started_at', 'completed_at',
])]
class BulkProductBatch extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'rows' => 'array',
            'total_rows' => 'integer',
            'created_rows' => 'integer',
            'failed_rows' => 'integer',
            'errors' => 'array',
            'created_products' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
