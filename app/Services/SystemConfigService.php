<?php

namespace App\Services;

use App\Models\SiteSetting;

/**
 * Applies admin-configurable System Settings (timezone, SMTP) onto the
 * runtime config for the current request. Called once from
 * AppServiceProvider::boot(). Blank SMTP fields leave whatever's in .env
 * untouched, matching "Leave blank to use the values in the .env file."
 */
class SystemConfigService
{
    public static function apply(): void
    {
        try {
            $settings = SiteSetting::current();
        } catch (\Throwable) {
            // DB not reachable/migrated yet (fresh install, migration in
            // progress) — fall back to whatever .env/config already has.
            return;
        }

        if ($settings->timezone) {
            try {
                new \DateTimeZone($settings->timezone);
                config(['app.timezone' => $settings->timezone]);
                date_default_timezone_set($settings->timezone);
            } catch (\Throwable) {
                // Invalid value somehow got saved — ignore, keep default.
            }
        }

        if ($settings->smtp_host) {
            config([
                'mail.default'                => 'smtp',
                'mail.mailers.smtp.host'       => $settings->smtp_host,
                'mail.mailers.smtp.port'       => $settings->smtp_port ?: 587,
                'mail.mailers.smtp.username'   => $settings->smtp_username,
                'mail.mailers.smtp.password'   => $settings->smtp_password,
                'mail.from.address'            => $settings->smtp_from_address ?: config('mail.from.address'),
                'mail.from.name'               => $settings->smtp_from_name ?: config('mail.from.name'),
            ]);
        }
    }
}
