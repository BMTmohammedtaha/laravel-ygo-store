<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('delivery_type', 20)->nullable()->after('shipping_method_name');
            $table->json('zr_stopdesk_snapshot')->nullable()->after('delivery_type');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->date('release_date')->nullable()->after('published_at');
            $table->index('release_date', 'idx_products_on_release_date');
        });

        Schema::create('zr_desks', function (Blueprint $table): void {
            $table->id();
            $table->string('zr_hub_id', 100);
            $table->string('pickup_point_name', 180);
            $table->foreignId('wilaya_id')->constrained()->cascadeOnDelete();
            $table->foreignId('baladiya_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('active')->default(true);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
            $table->unique(['zr_hub_id', 'wilaya_id', 'baladiya_id'], 'zr_desks_hub_destination_unique');
            $table->index(['wilaya_id', 'baladiya_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zr_desks');
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('idx_products_on_release_date');
            $table->dropColumn('release_date');
        });
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['delivery_type', 'zr_stopdesk_snapshot']);
        });
    }
};
