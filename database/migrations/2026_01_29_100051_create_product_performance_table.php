<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_performance', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignUuid('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->decimal('units_sold', 15, 3)->nullable();
            $table->decimal('revenue', 15, 2)->nullable();
            $table->decimal('profit', 15, 2)->nullable();
            $table->decimal('profit_margin', 5, 2)->nullable();
            $table->decimal('stock_turnover_days', 10, 2)->nullable();
            $table->integer('return_count')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('product_performance', function (Blueprint $table) {
            $table->index(['product_id', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_performance');
    }
};
