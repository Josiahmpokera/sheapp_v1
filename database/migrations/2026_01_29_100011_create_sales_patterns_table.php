<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_patterns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('pattern_type', 50)->nullable();
            $table->tinyInteger('day_of_week')->nullable();
            $table->tinyInteger('month')->nullable();
            $table->tinyInteger('hour_of_day')->nullable();
            $table->decimal('avg_quantity', 15, 3)->nullable();
            $table->decimal('std_deviation', 15, 3)->nullable();
            $table->decimal('confidence_score', 5, 2)->nullable();
            $table->timestamp('last_calculated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['store_id', 'product_id', 'pattern_type', 'day_of_week', 'month', 'hour_of_day'], 'sales_patterns_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_patterns');
    }
};
