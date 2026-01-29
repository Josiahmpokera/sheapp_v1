<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('phone_number', 20)->unique();
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('customer_type', 50)->default('retail');
            $table->decimal('credit_limit', 15, 2)->default(0);
            $table->decimal('current_credit_balance', 15, 2)->default(0);
            $table->integer('loyalty_points')->default(0);
            $table->string('loyalty_tier', 50)->default('bronze');
            $table->decimal('total_purchases', 15, 2)->default(0);
            $table->integer('total_visits')->default(0);
            $table->date('first_purchase_date')->nullable();
            $table->date('last_purchase_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('credit_score')->default(50);
            $table->integer('default_count')->default(0);
            $table->integer('on_time_payment_count')->default(0);
            $table->timestamps();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->index('phone_number');
            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
