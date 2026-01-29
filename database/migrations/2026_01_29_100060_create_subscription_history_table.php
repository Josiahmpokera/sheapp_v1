<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->timestamp('start_date');
            $table->timestamp('end_date')->nullable();
            $table->decimal('amount_paid', 15, 2)->nullable();
            $table->string('payment_method', 100)->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->string('status', 50)->default('active');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_history');
    }
};
