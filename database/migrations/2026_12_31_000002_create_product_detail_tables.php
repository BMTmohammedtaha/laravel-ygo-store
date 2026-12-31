<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decks', function (Blueprint $table): void {
            $table->foreignId('product_id')->primary()->constrained('products')->cascadeOnDelete();
            $table->text('description')->nullable();
            $table->string('format', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('deck_cards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('deck_id')->constrained('decks', 'product_id')->cascadeOnDelete();
            $table->foreignId('card_id')->constrained('cards')->restrictOnDelete();
            $table->foreignId('card_printing_id')->nullable()->constrained('card_printings')->nullOnDelete();
            $table->string('zone', 10);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['deck_id', 'zone']);
            $table->index('card_id');
        });

        Schema::create('product_set_details', function (Blueprint $table): void {
            $table->foreignId('product_id')->primary()->constrained('products')->cascadeOnDelete();
            $table->foreignId('card_set_id')->constrained('card_sets')->restrictOnDelete();
            $table->boolean('includes_full_set')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('sealed_product_details', function (Blueprint $table): void {
            $table->foreignId('product_id')->primary()->constrained('products')->cascadeOnDelete();
            $table->foreignId('card_set_id')->nullable()->constrained('card_sets')->nullOnDelete();
            $table->string('sealed_type', 30);
            $table->foreignId('language_id')->constrained('languages')->restrictOnDelete();
            $table->string('edition', 20);
            $table->date('release_date')->nullable();
            $table->string('manufacturer')->nullable();
            $table->timestamps();
            $table->index('sealed_type');
            $table->index('card_set_id');
        });

        Schema::create('lot_details', function (Blueprint $table): void {
            $table->foreignId('product_id')->primary()->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('card_count')->nullable();
            $table->text('composition_description')->nullable();
            $table->foreignId('condition_id')->nullable()->constrained('card_conditions')->nullOnDelete();
            $table->foreignId('language_id')->nullable()->constrained('languages')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lot_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('card_id')->nullable()->constrained('cards')->nullOnDelete();
            $table->string('description')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index('product_id');
        });

        Schema::create('accessory_details', function (Blueprint $table): void {
            $table->foreignId('product_id')->primary()->constrained('products')->cascadeOnDelete();
            $table->string('accessory_type', 20)->index();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('color', 50)->nullable();
            $table->string('dimensions', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accessory_details');
        Schema::dropIfExists('lot_items');
        Schema::dropIfExists('lot_details');
        Schema::dropIfExists('sealed_product_details');
        Schema::dropIfExists('product_set_details');
        Schema::dropIfExists('deck_cards');
        Schema::dropIfExists('decks');
    }
};
