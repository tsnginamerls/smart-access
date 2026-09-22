<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Email-delivered 2FA codes for admin login — kept separate from the
        // existing phone-keyed otp_codes table (buyer/seller SMS login OTP),
        // since this is a different channel (email) and a different audience
        // (role=admin only).
        Schema::create('admin_2fa_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code', 6);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index('user_id');
        });

        // One-time backup codes an admin can use instead of the emailed code
        // (mail outage, changed address, expired app password). Per-user, so
        // each admin manages their own set. Only the hash is stored.
        Schema::create('admin_mfa_backup_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code_hash');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_mfa_backup_codes');
        Schema::dropIfExists('admin_2fa_codes');
    }
};
