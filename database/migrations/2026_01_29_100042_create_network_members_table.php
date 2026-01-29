<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('network_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('network_name')->nullable();
            $table->string('member_status', 50)->default('active');
            $table->integer('trust_score')->default(50);
            $table->timestamp('joined_at')->useCurrent();
            $table->boolean('verified')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_members');
    }
};
