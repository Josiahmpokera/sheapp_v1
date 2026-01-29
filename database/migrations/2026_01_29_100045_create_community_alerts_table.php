<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('posted_by_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('alert_type', 50)->nullable();
            $table->text('alert_message');
            $table->string('severity', 50)->nullable();
            $table->string('region', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
        });

        Schema::table('community_alerts', function (Blueprint $table) {
            $table->index(['is_active', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_alerts');
    }
};
