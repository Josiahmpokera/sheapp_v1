<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('error_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('error_type', 100)->nullable();
            $table->text('error_message')->nullable();
            $table->text('stack_trace')->nullable();
            $table->json('context')->nullable();
            $table->string('severity', 50)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->boolean('resolved')->default(false);
            $table->timestamp('resolved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_logs');
    }
};
