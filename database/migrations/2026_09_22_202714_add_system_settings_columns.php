<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            // Footer / version
            $table->string('footer_text')->nullable();
            $table->boolean('show_version')->default(true);

            // Timezone applied to all timestamps, date displays, and generated PDFs.
            $table->string('timezone')->default('Asia/Manila');

            // Maintenance mode
            $table->boolean('maintenance_mode')->default(false);
            $table->text('maintenance_message')->nullable();

            // Brute-force login protection (complements the fixed per-minute
            // RateLimiter already in AppServiceProvider — this is the
            // configurable "N failed attempts -> locked for M minutes" kind).
            $table->unsignedSmallInteger('login_max_attempts')->default(5);
            $table->unsignedSmallInteger('login_lockout_minutes')->default(15);

            // Email / SMTP — used for admin 2FA codes and password-reset
            // email (buyer/seller notifications stay on SMS via Semaphore,
            // unchanged). Blank values fall back to whatever's in .env.
            $table->string('smtp_host')->nullable();
            $table->unsignedSmallInteger('smtp_port')->nullable();
            $table->string('smtp_username')->nullable();
            $table->text('smtp_password')->nullable(); // encrypted cast on the model
            $table->string('smtp_from_address')->nullable();
            $table->string('smtp_from_name')->nullable();

            // Admin 2FA via email — applies only to role=admin accounts.
            $table->boolean('admin_2fa_enabled')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn([
                'footer_text', 'show_version', 'timezone',
                'maintenance_mode', 'maintenance_message',
                'login_max_attempts', 'login_lockout_minutes',
                'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password',
                'smtp_from_address', 'smtp_from_name',
                'admin_2fa_enabled',
            ]);
        });
    }
};
