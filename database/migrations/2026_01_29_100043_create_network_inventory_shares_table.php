<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('network_inventory_shares', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('owner_tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->decimal('available_quantity', 15, 3)->nullable();
            $table->decimal('price', 15, 2)->nullable();
            $table->boolean('is_available_for_sharing')->default(true);
            $table->timestamps();
        });

        Schema::table('network_inventory_shares', function (Blueprint $table) {
            $table->index('owner_tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_inventory_shares');
    }
};
