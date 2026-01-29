<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_sales_summary', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->date('summary_date');
            $table->decimal('total_sales', 15, 2)->nullable();
            $table->integer('total_transactions')->nullable();
            $table->integer('total_customers')->nullable();
            $table->decimal('avg_transaction_value', 15, 2)->nullable();
            $table->foreignUuid('top_selling_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->decimal('cash_sales', 15, 2)->nullable();
            $table->decimal('mobile_money_sales', 15, 2)->nullable();
            $table->decimal('credit_sales', 15, 2)->nullable();
            $table->decimal('refunds', 15, 2)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['store_id', 'summary_date']);
        });

        Schema::table('daily_sales_summary', function (Blueprint $table) {
            $table->index(['store_id', 'summary_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_sales_summary');
    }
};
