<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the in-app SMTP settings (and whatever was saved in them — old
 * Brevo details). Mail settings now come only from the environment (MAIL_*
 * in the Render dashboard / .env), so the two can never conflict again.
 */
return new class extends Migration
{
    private array $columns = [
        'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password',
        'smtp_from_address', 'smtp_from_name',
    ];

    public function up(): void
    {
        $existing = array_values(array_filter($this->columns, fn ($c) => Schema::hasColumn('site_settings', $c)));

        if ($existing) {
            Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn($existing));
        }

        // SiteSetting::current() caches the row's attributes forever.
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('smtp_host')->nullable();
            $table->unsignedSmallInteger('smtp_port')->nullable();
            $table->string('smtp_username')->nullable();
            $table->text('smtp_password')->nullable();
            $table->string('smtp_from_address')->nullable();
            $table->string('smtp_from_name')->nullable();
        });

        Cache::forget('site_settings');
    }
};
