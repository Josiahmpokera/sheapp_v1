<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tra_submissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('submission_type', 50)->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->decimal('total_sales', 15, 2)->nullable();
            $table->decimal('total_vat', 15, 2)->nullable();
            $table->string('submission_status', 50)->default('pending');
            $table->json('submission_data')->nullable();
            $table->string('tra_reference', 100)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->json('response_data')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tra_submissions');
    }
};
