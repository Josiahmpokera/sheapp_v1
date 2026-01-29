<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tra_configuration', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('efd_serial_number', 100)->nullable();
            $table->string('vfd_serial_number', 100)->nullable();
            $table->date('registration_date')->nullable();
            $table->string('certificate_number', 100)->nullable();
            $table->text('api_endpoint')->nullable();
            $table->json('api_credentials')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_submission_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tra_configuration');
    }
};
