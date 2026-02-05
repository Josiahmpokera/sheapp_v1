<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('adjustment_number', 50)->unique();
            $table->string('adjustment_type', 50); // damage, theft, expiry, correction, count_variance, other
            $table->string('status', 30)->default('pending'); // pending, approved, rejected, completed
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('total_value_change', 15, 2)->default(0); // Total financial impact
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->foreignUuid('stock_count_id')->nullable(); // Link to physical count if from count variance
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'status']);
            $table->index('adjustment_type');
            $table->index('created_at');
        });

        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('adjustment_id')->constrained('stock_adjustments')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignUuid('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignUuid('batch_id')->nullable()->constrained('stock_batches')->nullOnDelete();
            $table->decimal('quantity_before', 15, 3);
            $table->decimal('quantity_change', 15, 3); // Positive for additions, negative for reductions
            $table->decimal('quantity_after', 15, 3);
            $table->decimal('unit_cost', 15, 2)->nullable();
            $table->decimal('value_change', 15, 2)->nullable(); // quantity_change * unit_cost
            $table->text('item_reason')->nullable(); // Specific reason for this item
            $table->timestamps();

            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
        Schema::dropIfExists('stock_adjustments');
    }
};
