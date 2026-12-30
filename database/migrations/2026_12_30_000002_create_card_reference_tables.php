<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archetypes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('card_rarities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug')->unique();
            $table->string('abbreviation', 20)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('card_conditions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('slug')->unique();
            $table->string('abbreviation', 10);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('card_sets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code', 20)->unique();
            $table->date('release_date')->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('image_thumb_path')->nullable();
            $table->unsignedSmallInteger('total_cards')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('name');
        });

        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->string('name')->index();
            $table->string('search_name')->index();
            $table->string('slug')->unique();
            $table->string('card_type', 40)->index();
            $table->string('monster_type', 50)->nullable()->index();
            $table->string('attribute', 20)->nullable()->index();
            $table->unsignedTinyInteger('level')->nullable();
            $table->unsignedTinyInteger('rank')->nullable();
            $table->unsignedTinyInteger('link_rating')->nullable();
            $table->integer('atk')->nullable();
            $table->integer('def')->nullable();
            $table->foreignId('archetype_id')->nullable()->constrained('archetypes')->nullOnDelete();
            $table->text('card_text')->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('image_thumb_path')->nullable();
            $table->string('image_source_url', 2048)->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();

            $table->index(['card_type', 'attribute']);
            $table->index('level');
            $table->index('atk');
            $table->index('def');
        });

        Schema::create('card_printings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained('cards')->restrictOnDelete();
            $table->foreignId('card_set_id')->constrained('card_sets')->restrictOnDelete();
            $table->string('set_code', 30)->index();
            $table->string('card_number', 20);
            $table->foreignId('rarity_id')->constrained('card_rarities')->restrictOnDelete();
            $table->foreignId('language_id')->constrained('languages')->restrictOnDelete();
            $table->string('edition', 20);
            $table->string('image_path')->nullable();
            $table->string('image_thumb_path')->nullable();
            $table->timestamps();

            $table->unique(['card_set_id', 'card_number', 'rarity_id', 'language_id', 'edition'], 'card_printings_unique_identity');
            $table->index('rarity_id');
            $table->index('language_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_printings');
        Schema::dropIfExists('cards');
        Schema::dropIfExists('card_sets');
        Schema::dropIfExists('languages');
        Schema::dropIfExists('card_conditions');
        Schema::dropIfExists('card_rarities');
        Schema::dropIfExists('archetypes');
    }
};
