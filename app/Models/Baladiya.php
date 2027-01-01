<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $code
 * @property int $wilaya_id
 * @property string $name_fr
 * @property string|null $name_ar
 * @property string|null $zr_territory_id
 * @property string|null $zr_parent_territory_id
 */
#[Fillable(['code', 'wilaya_id', 'name_fr', 'name_ar', 'zr_territory_id', 'zr_parent_territory_id'])]
class Baladiya extends Model
{
    /**
     * @return BelongsTo<Wilaya, $this>
     */
    public function wilaya(): BelongsTo
    {
        return $this->belongsTo(Wilaya::class);
    }
}
