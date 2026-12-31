<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name_fr
 * @property string|null $name_ar
 * @property string|null $zr_territory_id
 */
#[Fillable(['code', 'name_fr', 'name_ar', 'zr_territory_id'])]
class Wilaya extends Model
{
    /**
     * @return HasMany<Baladiya, $this>
     */
    public function baladiyas(): HasMany
    {
        return $this->hasMany(Baladiya::class);
    }
}
