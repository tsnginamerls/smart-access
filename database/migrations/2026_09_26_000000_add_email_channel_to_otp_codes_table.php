<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds an email channel to otp_codes (previously phone-only), so forgot-
 * password can send a code via SMTP/Brevo when a user has no working phone
 * number, alongside the existing Semaphore SMS channel. A row now has either
 * phone or email set, never both.
 *
 * Dropping and recreating rather than altering columns in place (which would
 * need doctrine/dbal for the nullable phone change) is safe here specifically
 * because otp_codes only ever holds short-lived data — every code expires
 * within 10 minutes (OtpService/AdminTwoFactorService) and nothing else has
 * a foreign key into this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('otp_codes');

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('code', 6);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index('phone');
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_codes');

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20);
            $table->string('code', 6);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index('phone');
        });
    }
};
