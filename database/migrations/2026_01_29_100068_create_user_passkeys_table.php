<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Passkey (WebAuthn) credentials per user.
     * User can register one or more passkeys; owner can allow passkey as login/lock method.
     */
    public function up(): void
    {
        Schema::create('user_passkeys', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('credential_id', 500)->unique()->comment('WebAuthn credential id');
            $table->text('public_key')->comment('WebAuthn public key');
            $table->unsignedInteger('sign_count')->default(0);
            $table->string('transports', 100)->nullable()->comment('e.g. internal,usb');
            $table->string('device_name', 255)->nullable()->comment('User-friendly name: e.g. iPhone, MacBook');
            $table->timestamp('created_at')->useCurrent();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_passkeys');
    }
};
