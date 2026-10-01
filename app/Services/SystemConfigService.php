<?php

namespace App\Services;

use App\Models\SiteSetting;

/**
 * Applies admin-configurable System Settings (timezone) onto the runtime
 * config for the current request. Called once from AppServiceProvider::boot().
 *
 * Mail is intentionally NOT configurable here: SMTP settings come only from
 * the environment (MAIL_* in the Render dashboard / .env). An in-app SMTP
 * override used to silently replace those settings and break admin 2FA
 * emails, so it was removed.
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
    }
}
