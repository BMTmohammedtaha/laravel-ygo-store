<?php

namespace App\Models;

use App\Enums\ContactMessageStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property string $email
 * @property string $subject
 * @property string $message
 * @property ContactMessageStatus $status
 * @property CarbonInterface|null $read_at
 * @property CarbonInterface|null $created_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'name', 'email', 'subject', 'message', 'status', 'read_at'])]
class ContactMessage extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['status' => ContactMessageStatus::class, 'read_at' => 'datetime'];
    }
}
