<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('owner_id')->nullable()->after('category_id')->constrained('users')->restrictOnDelete();
            $table->index(['owner_id', 'status']);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('owner_name_snapshot')->nullable()->after('product_snapshot');
            $table->string('owner_email_snapshot')->nullable()->after('owner_name_snapshot');
            $table->unsignedBigInteger('owner_user_id_snapshot')->nullable()->after('owner_email_snapshot')->index();
        });

        Schema::create('order_owner_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('owner_key', 64);
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_email');
            $table->string('recipient_name')->nullable();
            $table->timestamp('dashboard_notified_at')->nullable();
            $table->timestamp('email_sent_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['order_id', 'owner_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_owner_notifications');

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn(['owner_name_snapshot', 'owner_email_snapshot']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex(['owner_id', 'status']);
            $table->dropConstrainedForeignId('owner_id');
        });
    }
};
