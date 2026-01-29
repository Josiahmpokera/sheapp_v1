<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_credit_profile', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->integer('credit_score')->default(0);
            $table->decimal('total_revenue_12m', 15, 2)->nullable();
            $table->decimal('avg_monthly_revenue', 15, 2)->nullable();
            $table->integer('revenue_consistency_score')->nullable();
            $table->decimal('inventory_turnover_ratio', 10, 2)->nullable();
            $table->decimal('debt_to_income_ratio', 10, 2)->nullable();
            $table->integer('payment_history_score')->nullable();
            $table->integer('business_age_months')->nullable();
            $table->timestamp('last_calculated_at')->useCurrent()->useCurrentOnUpdate();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_credit_profile');
    }
};
