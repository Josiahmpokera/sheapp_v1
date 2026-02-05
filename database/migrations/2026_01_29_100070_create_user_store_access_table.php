<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This table controls shop-level permissions for users.
     * Users can have different access levels per store.
     */
    public function up(): void
    {
        Schema::create('user_store_access', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->uuid('store_id');
            
            // Access level: view_only, operate, manage, full_access
            // - view_only: Can only view store data (dashboard, reports)
            // - operate: Can process sales, view inventory
            // - manage: Can manage inventory, staff, view reports
            // - full_access: All permissions including settings
            $table->string('access_level', 50)->default('operate');
            
            // Specific permission overrides (JSON)
            // Allows granular control beyond access_level
            $table->json('permissions_override')->nullable();
            
            // Whether this is the user's primary/default store
            $table->boolean('is_primary')->default(false);
            
            // Access validity period (for temporary access)
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            
            // Who granted this access
            $table->unsignedBigInteger('granted_by')->nullable();
            $table->timestamp('granted_at')->useCurrent();
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // Each user can only have one access record per store
            $table->unique(['user_id', 'store_id']);
            
            // Foreign keys
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
            
            $table->foreign('store_id')
                ->references('id')
                ->on('stores')
                ->cascadeOnDelete();
            
            $table->foreign('granted_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            
            // Indexes for performance
            $table->index('user_id');
            $table->index('store_id');
            $table->index('access_level');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_store_access');
    }
};
