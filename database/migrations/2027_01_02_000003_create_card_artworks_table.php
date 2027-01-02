<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_artworks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('card_id')->constrained('cards')->cascadeOnDelete();
            $table->unsignedBigInteger('provider_artwork_id')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['card_id', 'provider_artwork_id']);
            $table->index(['card_id', 'is_primary']);
            $table->index(['card_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_artworks');
    }
};
