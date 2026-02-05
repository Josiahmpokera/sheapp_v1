<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('variant_name'); // e.g., "Small", "Red", "500ml"
            $table->string('variant_type', 50); // size, color, material, volume, etc.
            $table->string('sku', 100)->nullable(); // Variant-specific SKU
            $table->string('barcode', 100)->nullable(); // Variant-specific barcode
            $table->decimal('cost_price', 15, 2)->nullable(); // Override parent if set
            $table->decimal('selling_price', 15, 2)->nullable(); // Override parent if set
            $table->decimal('weight', 10, 3)->nullable();
            $table->string('weight_unit', 20)->nullable(); // kg, g, lb, etc.
            $table->json('attributes')->nullable(); // Additional variant attributes
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'variant_type']);
            $table->index('sku');
            $table->index('barcode');
        });

        // Add variant_id to inventory table for variant-level tracking
        Schema::table('inventory', function (Blueprint $table) {
            $table->foreignUuid('variant_id')->nullable()->after('product_id')
                  ->constrained('product_variants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inventory', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
        });
        
        Schema::dropIfExists('product_variants');
    }
};
