<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Multi-Business User Support
     * 
     * Allows users to belong to multiple businesses/tenants with different
     * roles and permissions per tenant. This enables scenarios like:
     * - A consultant managing multiple client businesses
     * - A business owner with multiple separate businesses
     * - Staff working at different businesses
     */
    public function up(): void
    {
        // Create user_tenants table (only if it doesn't exist)
        if (!Schema::hasTable('user_tenants')) {
            Schema::create('user_tenants', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
                
                // Role within this specific tenant
                $table->string('role', 50)->default('staff'); // owner, admin, manager, cashier, staff
                
                // Is this the tenant that created/owns this user?
                $table->boolean('is_owner')->default(false);
                
                // Is this the user's primary/default tenant?
                $table->boolean('is_primary')->default(false);
                
                // Status within this tenant
                $table->boolean('is_active')->default(true);
                $table->string('status', 30)->default('active'); // active, suspended, blocked
                
                // Custom job title within this tenant
                $table->string('job_title', 100)->nullable();
                
                // Timestamps for membership
                $table->timestamp('joined_at')->useCurrent();
                $table->timestamp('last_accessed_at')->nullable();
                
                // Who added this user to this tenant
                $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
                
                $table->timestamps();

                // Each user can only have one membership per tenant
                $table->unique(['user_id', 'tenant_id']);
                
                // Index for efficient lookups
                $table->index(['user_id', 'is_active']);
                $table->index(['tenant_id', 'is_active']);
                $table->index(['tenant_id', 'role']);
            });
        }

        // Modify user_permissions table for tenant-scoped permissions
        // BEST PRACTICE: Drop FK first, then index, then modify
        
        // Step 1: Check if the old unique index exists
        $indexExists = DB::select("SHOW INDEX FROM user_permissions WHERE Key_name = 'user_permissions_user_id_permission_key_unique'");
        
        if (!empty($indexExists)) {
            // Step 2: Find and drop any foreign key that depends on user_id
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM information_schema.TABLE_CONSTRAINTS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'user_permissions' 
                AND CONSTRAINT_TYPE = 'FOREIGN KEY'
            ");
            
            // Drop all foreign keys first (BEST PRACTICE)
            foreach ($foreignKeys as $fk) {
                DB::statement("ALTER TABLE user_permissions DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
            }
            
            // Step 3: Now safe to drop the unique index
            DB::statement('ALTER TABLE user_permissions DROP INDEX user_permissions_user_id_permission_key_unique');
            
            // Step 4: Re-add the user_id foreign key
            Schema::table('user_permissions', function (Blueprint $table) {
                $table->foreign('user_id')
                      ->references('id')
                      ->on('users')
                      ->cascadeOnDelete();
            });
        }

        // Step 5: Add the tenant_id column (only if it doesn't exist)
        if (!Schema::hasColumn('user_permissions', 'tenant_id')) {
            Schema::table('user_permissions', function (Blueprint $table) {
                $table->uuid('tenant_id')->nullable()->after('user_id');
            });
        }

        // Step 6: Add the new unique constraint and tenant foreign key (only if not already added)
        $newIndexExists = DB::select("SHOW INDEX FROM user_permissions WHERE Key_name = 'user_permissions_user_tenant_permission_unique'");
        if (empty($newIndexExists)) {
            Schema::table('user_permissions', function (Blueprint $table) {
                // Add foreign key constraint for tenant_id
                $table->foreign('tenant_id')
                      ->references('id')
                      ->on('tenants')
                      ->cascadeOnDelete();
                
                // Add new unique constraint including tenant_id
                $table->unique(['user_id', 'tenant_id', 'permission_key'], 'user_permissions_user_tenant_permission_unique');
            });
        }
    }

    public function down(): void
    {
        // Step 1: Drop the tenant_id foreign key first (BEST PRACTICE)
        $tenantFkExists = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.TABLE_CONSTRAINTS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'user_permissions' 
            AND CONSTRAINT_TYPE = 'FOREIGN KEY'
            AND CONSTRAINT_NAME LIKE '%tenant_id%'
        ");
        
        if (!empty($tenantFkExists)) {
            foreach ($tenantFkExists as $fk) {
                DB::statement("ALTER TABLE user_permissions DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
            }
        }

        // Step 2: Drop the new unique constraint
        $newIndexExists = DB::select("SHOW INDEX FROM user_permissions WHERE Key_name = 'user_permissions_user_tenant_permission_unique'");
        if (!empty($newIndexExists)) {
            DB::statement('ALTER TABLE user_permissions DROP INDEX user_permissions_user_tenant_permission_unique');
        }

        // Step 3: Restore the old unique constraint if it doesn't exist
        $oldIndexExists = DB::select("SHOW INDEX FROM user_permissions WHERE Key_name = 'user_permissions_user_id_permission_key_unique'");
        if (empty($oldIndexExists)) {
            Schema::table('user_permissions', function (Blueprint $table) {
                $table->unique(['user_id', 'permission_key']);
            });
        }

        // Step 4: Drop the tenant_id column if it exists
        if (Schema::hasColumn('user_permissions', 'tenant_id')) {
            Schema::table('user_permissions', function (Blueprint $table) {
                $table->dropColumn('tenant_id');
            });
        }
        
        // Drop user_tenants table
        Schema::dropIfExists('user_tenants');
    }
};
