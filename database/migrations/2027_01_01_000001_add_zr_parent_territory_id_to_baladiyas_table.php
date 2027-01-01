<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('baladiyas', function (Blueprint $table): void {
            $table->uuid('zr_parent_territory_id')->nullable()->after('zr_territory_id');
        });
    }

    public function down(): void
    {
        Schema::table('baladiyas', function (Blueprint $table): void {
            $table->dropColumn('zr_parent_territory_id');
        });
    }
};
