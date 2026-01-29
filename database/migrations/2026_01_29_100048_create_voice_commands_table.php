<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voice_commands', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->text('command_text');
            $table->string('original_language', 10)->nullable();
            $table->string('command_type', 50)->nullable();
            $table->string('intent_detected', 100)->nullable();
            $table->json('entities_extracted')->nullable();
            $table->boolean('was_successful')->nullable();
            $table->json('result_data')->nullable();
            $table->integer('processing_time_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_commands');
    }
};
