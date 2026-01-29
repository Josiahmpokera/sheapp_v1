<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offline_sync_queue', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('entity_type', 100)->nullable();
            $table->uuid('entity_id');
            $table->string('operation', 50)->nullable();
            $table->json('data_snapshot');
            $table->integer('priority')->default(5);
            $table->string('status', 50)->default('pending');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('synced_at')->nullable();
            $table->integer('retry_count')->default(0);
            $table->text('error_message')->nullable();
        });

        Schema::table('offline_sync_queue', function (Blueprint $table) {
            $table->index('store_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_sync_queue');
    }
};
