<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wilayas', function (Blueprint $table): void {
            $table->id();
            $table->char('code', 2)->unique();
            $table->string('name_fr', 120);
            $table->string('name_ar', 120)->nullable();
            $table->uuid('zr_territory_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('baladiyas', function (Blueprint $table): void {
            $table->id();
            $table->char('code', 6)->unique();
            $table->foreignId('wilaya_id')->constrained()->cascadeOnDelete();
            $table->string('name_fr', 160);
            $table->string('name_ar', 160)->nullable();
            $table->uuid('zr_territory_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['wilaya_id', 'name_fr']);
            $table->index(['wilaya_id', 'name_ar']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baladiyas');
        Schema::dropIfExists('wilayas');
    }
};
