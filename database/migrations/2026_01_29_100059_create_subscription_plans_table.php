<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('plan_name', 100);
            $table->string('plan_code', 50)->unique();
            $table->decimal('monthly_price', 15, 2)->nullable();
            $table->decimal('transaction_fee_percent', 5, 2)->nullable();
            $table->integer('max_stores')->nullable();
            $table->integer('max_products')->nullable();
            $table->integer('max_users')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
