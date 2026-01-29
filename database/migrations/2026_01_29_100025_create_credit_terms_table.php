<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_terms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('term_name', 100);
            $table->integer('duration_days');
            $table->decimal('interest_rate', 5, 2)->default(0);
            $table->integer('minimum_credit_score')->default(50);
            $table->decimal('maximum_amount', 15, 2)->nullable();
            $table->string('payment_frequency', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_terms');
    }
};
