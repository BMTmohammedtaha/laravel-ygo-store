<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $table): void {
            $table->unsignedBigInteger('ygoprodeck_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table): void {
            $table->dropUnique(['ygoprodeck_id']);
            $table->dropColumn('ygoprodeck_id');
        });
    }
};
