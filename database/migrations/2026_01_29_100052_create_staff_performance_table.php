<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_performance', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->decimal('total_sales', 15, 2)->nullable();
            $table->integer('transaction_count')->nullable();
            $table->decimal('avg_transaction_value', 15, 2)->nullable();
            $table->integer('customer_count')->nullable();
            $table->integer('refund_count')->nullable();
            $table->integer('void_count')->nullable();
            $table->decimal('commission_earned', 15, 2)->nullable();
            $table->decimal('performance_score', 5, 2)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_performance');
    }
};
