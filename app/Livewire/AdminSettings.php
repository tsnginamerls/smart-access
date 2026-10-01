<?php

namespace App\Livewire;

use App\Mail\SmtpTestMail;
use App\Models\SiteSetting;
use App\Services\AdminTwoFactorService;
use App\Services\AuditService;
use App\Services\CodeMailer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class AdminSettings extends Component
{
    public string $site_name = '';
    public string $tagline = '';

    // Logo path already saved in DB. The logo is uploaded via a plain HTML
    // form + AdminSettingsController::uploadLogo(), not through Livewire —
    // see that controller's docblock for why. removeLogo() below is
    // unaffected since deleting doesn't involve a file upload.
    public ?string $currentLogo = null;

    // Footer / version
    public string $footer_text = '';
    public bool $show_version = true;

    // Timezone
    public string $timezone = 'Asia/Manila';

    // Maintenance mode
    public bool $maintenance_mode = false;
    public string $maintenance_message = '';

    // Brute-force login protection
    public int $login_max_attempts = 5;
    public int $login_lockout_minutes = 15;

    // Admin 2FA
    public bool $admin_2fa_enabled = false;
    public int $backupCodesRemaining = 0;

    /** @var array<int, string>|null Only populated right after regenerating — shown once. */
    public ?array $freshBackupCodes = null;

    public function mount(): void
    {
        $settings = SiteSetting::current();

        $this->site_name   = $settings->site_name;
        $this->tagline      = $settings->tagline ?? '';
        $this->currentLogo = $settings->logo_path;

        $this->footer_text = $settings->footer_text ?? '';
        $this->show_version = $settings->show_version;

        $this->timezone = $settings->timezone ?: 'Asia/Manila';

        $this->maintenance_mode = $settings->maintenance_mode;
        $this->maintenance_message = $settings->maintenance_message ?? '';

        $this->login_max_attempts = $settings->login_max_attempts ?: 5;
        $this->login_lockout_minutes = $settings->login_lockout_minutes ?: 15;

        $this->admin_2fa_enabled = $settings->admin_2fa_enabled;
        $this->backupCodesRemaining = app(AdminTwoFactorService::class)->remainingBackupCodes(Auth::user());
    }

    public function removeLogo(): void
    {
        if ($this->currentLogo) {
            Storage::disk(config('filesystems.public_disk'))->delete($this->currentLogo);
        }

        SiteSetting::current()->update(['logo_path' => null]);
        $this->currentLogo = null;

        AuditService::log('settings.logo_removed', 'Admin removed the site logo (reverted to default).');
        $this->dispatch('toast', message: 'Logo removed — using default.', type: 'warning');
    }

    public function save(): void
    {
        $this->validate([
            'site_name' => 'required|string|max:255',
            'tagline'   => 'nullable|string|max:255',
        ]);

        $settings = SiteSetting::current();

        $settings->update([
            'site_name' => $this->site_name,
            'tagline'   => $this->tagline ?: null,
        ]);

        AuditService::log('settings.updated', 'Admin updated site branding settings.', $settings, [
            'site_name' => $this->site_name,
            'tagline'   => $this->tagline,
        ]);

        $this->dispatch('toast', message: 'Settings saved.', type: 'success');
    }

    public function saveFooter(): void
    {
        $this->validate([
            'footer_text' => 'nullable|string|max:255',
        ]);

        SiteSetting::current()->update([
            'footer_text'  => $this->footer_text ?: null,
            'show_version' => $this->show_version,
        ]);

        AuditService::log('settings.updated', 'Admin updated footer settings.');
        $this->dispatch('toast', message: 'Footer settings saved.', type: 'success');
    }

    public function saveTimezone(): void
    {
        $this->validate([
            'timezone' => 'required|string|timezone',
        ]);

        SiteSetting::current()->update(['timezone' => $this->timezone]);

        AuditService::log('settings.updated', "Admin changed the system timezone to {$this->timezone}.");
        $this->dispatch('toast', message: 'Timezone saved.', type: 'success');
    }

    public function saveMaintenance(): void
    {
        $this->validate([
            'maintenance_message' => 'nullable|string|max:1000',
        ]);

        $wasOn = SiteSetting::current()->maintenance_mode;

        SiteSetting::current()->update([
            'maintenance_mode'    => $this->maintenance_mode,
            'maintenance_message' => $this->maintenance_message ?: null,
        ]);

        if ($wasOn !== $this->maintenance_mode) {
            AuditService::log(
                $this->maintenance_mode ? 'settings.maintenance_enabled' : 'settings.maintenance_disabled',
                $this->maintenance_mode ? 'Admin turned maintenance mode ON.' : 'Admin turned maintenance mode OFF.'
            );
        }

        $this->dispatch('toast', message: 'Maintenance settings saved.', type: $this->maintenance_mode ? 'warning' : 'success');
    }

    public function saveLoginLimits(): void
    {
        $this->validate([
            'login_max_attempts'    => 'required|integer|min:3|max:20',
            'login_lockout_minutes' => 'required|integer|min:1|max:1440',
        ]);

        SiteSetting::current()->update([
            'login_max_attempts'    => $this->login_max_attempts,
            'login_lockout_minutes' => $this->login_lockout_minutes,
        ]);

        AuditService::log('settings.updated', 'Admin updated login attempt limits.');
        $this->dispatch('toast', message: 'Login limits saved.', type: 'success');
    }

    /**
     * Email always goes through the SMTP settings in the hosting environment
     * (MAIL_* in the Render dashboard / .env) — there's no in-app SMTP form,
     * so nothing here can override or conflict with them. The test goes to
     * the same inbox that receives admin 2FA codes.
     */
    public function sendTestEmail(): void
    {
        $to = AdminTwoFactorService::deliveryAddress(Auth::user());

        if (! $to) {
            $this->dispatch('toast', message: 'No email address is set to receive admin codes.', type: 'error');
            return;
        }

        if (CodeMailer::send($to, new SmtpTestMail(), 'Settings test')) {
            Cache::put(self::TEST_EMAIL_OK_KEY, now()->timestamp, now()->addDay());
            AuditService::log('settings.smtp_test', "Admin sent a test email to {$to}.");
            $this->dispatch('toast', message: "Test email sent to {$to}.", type: 'success');
        } else {
            AuditService::log('settings.smtp_test', 'Test email failed: ' . (CodeMailer::lastResult()['error'] ?? 'unknown error'));
            $this->dispatch('toast', message: 'Could not send the test email — check the mail settings on the hosting dashboard.', type: 'error');
        }
    }

    /** Set when a Send Test Email succeeds; turning 2FA on requires one within the last 24h. */
    public const TEST_EMAIL_OK_KEY = 'mail:test_ok_at';

    /**
     * Turning 2FA ON is refused unless email has just been proven to work AND
     * there's a way back in if it later fails (backup codes or
     * ADMIN_RECOVERY_CODE) — otherwise one email outage locks every admin out.
     * Turning it OFF is always allowed.
     */
    public function saveTwoFactorToggle(): void
    {
        if ($this->admin_2fa_enabled) {
            $problems = [];

            if (! Cache::get(self::TEST_EMAIL_OK_KEY)) {
                $problems[] = 'press "Send Test Email" (under Email) and make sure it arrives';
            }
            if (app(AdminTwoFactorService::class)->remainingBackupCodes(Auth::user()) === 0 && ! AdminTwoFactorService::hasRecoveryCode()) {
                $problems[] = 'generate backup codes (or set ADMIN_RECOVERY_CODE on the hosting dashboard)';
            }

            if ($problems) {
                $this->admin_2fa_enabled = false;
                $this->dispatch('toast', message: 'Before turning on 2FA, please ' . implode(' and ', $problems) . ' — so you can never be locked out.', type: 'error');
                return;
            }
        }

        SiteSetting::current()->update(['admin_2fa_enabled' => $this->admin_2fa_enabled]);

        AuditService::log(
            $this->admin_2fa_enabled ? 'settings.2fa_enabled' : 'settings.2fa_disabled',
            $this->admin_2fa_enabled ? 'Admin enabled 2FA for admin accounts.' : 'Admin disabled 2FA for admin accounts.'
        );

        $this->dispatch('toast', message: 'Two-factor authentication ' . ($this->admin_2fa_enabled ? 'enabled.' : 'disabled.'), type: 'success');
    }

    public function regenerateBackupCodes(): void
    {
        $this->freshBackupCodes = app(AdminTwoFactorService::class)->regenerateBackupCodes(Auth::user());
        $this->backupCodesRemaining = count($this->freshBackupCodes);

        AuditService::log('settings.2fa_backup_codes_regenerated', 'Admin regenerated their MFA backup codes.');
        $this->dispatch('toast', message: 'New backup codes generated — save them now, they won\'t be shown again.', type: 'warning');
    }

    public function dismissBackupCodes(): void
    {
        $this->freshBackupCodes = null;
    }

    /**
     * Read-only summary of how email is sent (never includes secrets).
     * Resend sends over HTTPS — required on Render's free plan, which blocks
     * outbound SMTP ports.
     */
    private function mailStatus(): array
    {
        $mailer = config('mail.default');

        [$method, $configured] = match ($mailer) {
            'resend' => ['Resend API (HTTPS)', filled(config('services.resend.key'))],
            'smtp'   => [
                'SMTP — ' . config('mail.mailers.smtp.host') . ':' . config('mail.mailers.smtp.port'),
                filled(config('mail.mailers.smtp.username')) && filled(config('mail.mailers.smtp.password')),
            ],
            default  => [ucfirst((string) $mailer) . ' (emails are not actually sent)', false],
        };

        return [
            'method'     => $method,
            'from'       => config('mail.from.address'),
            'configured' => $configured,
            'codes_to'   => AdminTwoFactorService::deliveryAddress(Auth::user()),
        ];
    }

    public function render()
    {
        return view('livewire.admin-settings', [
            'timezones' => \DateTimeZone::listIdentifiers(),
            // Read-only view of the active mail settings (never the password).
            'mail' => $this->mailStatus(),
        ]);
    }
}
