<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            foreach ([
                'currency.code' => 'DZD',
                'currency.symbol' => 'DA',
                'currency.locale' => 'fr_DZ',
            ] as $key => $value) {
                DB::table('store_settings')->updateOrInsert(
                    ['key' => $key],
                    ['value' => $value, 'type' => 'string', 'group' => 'currency', 'updated_at' => now()],
                );
            }

            DB::table('carts')->update(['currency' => 'DZD']);
        });
    }

    public function down(): void
    {
        // Currency values and active carts are not automatically converted back.
    }
};
