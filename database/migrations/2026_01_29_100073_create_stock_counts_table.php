<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stock count sessions (cycle counting / physical inventory)
        Schema::create('stock_counts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('count_number', 50)->unique();
            $table->string('count_type', 30); // full, cycle, spot, category
            $table->string('status', 30)->default('draft'); // draft, in_progress, completed, cancelled, reconciled
            $table->foreignUuid('category_id')->nullable()->constrained('product_categories')->nullOnDelete(); // For category-specific counts
            $table->string('location_filter', 100)->nullable(); // Filter by location in store
            $table->text('notes')->nullable();
            $table->integer('total_items_expected')->default(0);
            $table->integer('total_items_counted')->default(0);
            $table->integer('items_with_variance')->default(0);
            $table->decimal('total_variance_value', 15, 2)->default(0);
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('completed_by')->nullable()->constrained('users');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'status']);
            $table->index('count_type');
        });

        // Individual item counts within a count session
        Schema::create('stock_count_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('stock_count_id')->constrained('stock_counts')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignUuid('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignUuid('batch_id')->nullable()->constrained('stock_batches')->nullOnDelete();
            $table->decimal('expected_quantity', 15, 3); // System quantity at start
            $table->decimal('counted_quantity', 15, 3)->nullable(); // Actual physical count
            $table->decimal('variance', 15, 3)->nullable(); // counted - expected
            $table->decimal('unit_cost', 15, 2)->nullable();
            $table->decimal('variance_value', 15, 2)->nullable(); // variance * unit_cost
            $table->string('variance_reason', 100)->nullable(); // Categorized reason for variance
            $table->text('notes')->nullable();
            $table->foreignId('counted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('counted_at')->nullable();
            $table->boolean('is_reconciled')->default(false);
            $table->timestamps();

            $table->index('product_id');
            $table->index('stock_count_id');
        });

        // Add reference to stock_adjustments for linking count-based adjustments
        Schema::table('stock_adjustments', function (Blueprint $table) {
            // Modification handled via migration creation order - already included in previous migration
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_count_items');
        Schema::dropIfExists('stock_counts');
    }
};
