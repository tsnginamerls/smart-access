<?php

namespace App\Console\Commands;

use App\Models\SiteSetting;
use App\Services\AuditService;
use Illuminate\Console\Command;

/**
 * Emergency switch: turns admin 2FA off from the server when every other way
 * in (email, SMS, backup codes, ADMIN_RECOVERY_CODE) has failed. Needs shell
 * access to the server, which is a stronger credential than the admin login.
 */
class AdminDisableTwoFactorCommand extends Command
{
    protected $signature = 'admin:2fa-disable';

    protected $description = 'Turn off admin two-factor authentication (emergency use)';

    public function handle(): int
    {
        if (! SiteSetting::current()->admin_2fa_enabled) {
            $this->info('Admin 2FA is already off.');

            return self::SUCCESS;
        }

        SiteSetting::current()->update(['admin_2fa_enabled' => false]);
        AuditService::log('settings.2fa_disabled', 'Admin 2FA turned off from the server with `php artisan admin:2fa-disable`.');

        $this->info('Admin 2FA is now off. Admins can log in with their password only.');
        $this->line('Turn it back on in Admin → Settings once email is working.');

        return self::SUCCESS;
    }
}
