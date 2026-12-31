<?php

namespace App\Models;

use App\Enums\ContactMessageStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'name', 'email', 'subject', 'message', 'status', 'read_at'])]
class ContactMessage extends Model
{
    protected function casts(): array
    {
        return ['status' => ContactMessageStatus::class, 'read_at' => 'datetime'];
    }
}
