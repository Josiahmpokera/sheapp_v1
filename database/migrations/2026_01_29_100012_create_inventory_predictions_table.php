<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_predictions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->date('predicted_date');
            $table->decimal('predicted_quantity_needed', 15, 3)->nullable();
            $table->decimal('current_stock', 15, 3)->nullable();
            $table->decimal('suggested_order_quantity', 15, 3)->nullable();
            $table->decimal('confidence_level', 5, 2)->nullable();
            $table->json('factors_considered')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->boolean('is_actioned')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_predictions');
    }
};
