<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'owner_key', 'owner_user_id', 'recipient_email', 'recipient_name', 'dashboard_notified_at', 'email_sent_at'])]
class OrderOwnerNotification extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    protected function casts(): array
    {
        return ['dashboard_notified_at' => 'datetime', 'email_sent_at' => 'datetime', 'created_at' => 'datetime'];
    }
}
