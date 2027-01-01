<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['zr_hub_id', 'pickup_point_name', 'wilaya_id', 'baladiya_id', 'active', 'synced_at'])]
class ZrDesk extends Model
{
    protected function casts(): array
    {
        return ['active' => 'boolean', 'synced_at' => 'datetime'];
    }

    /** @return BelongsTo<Wilaya, $this> */
    public function wilaya(): BelongsTo
    {
        return $this->belongsTo(Wilaya::class);
    }

    /** @return BelongsTo<Baladiya, $this> */
    public function baladiya(): BelongsTo
    {
        return $this->belongsTo(Baladiya::class);
    }
}
