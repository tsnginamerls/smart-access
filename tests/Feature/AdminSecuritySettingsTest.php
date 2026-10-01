<?php

namespace Tests\Feature;

use App\Livewire\AdminSettings;
use App\Mail\AdminTwoFactorCodeMail;
use App\Mail\SmtpTestMail;
use App\Models\AdminMfaBackupCode;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AdminTwoFactorService;
use App\Services\SystemConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Covers the new System Settings features added on top of the existing
 * (already-tested) branding/logo settings: footer/timezone, brute-force
 * login lockout, maintenance mode, SMTP config + test email, and admin
 * 2FA via email + backup codes.
 */
class AdminSecuritySettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    // ---- Footer / timezone ----

    public function test_admin_can_save_footer_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('footer_text', 'Custom Footer')
            ->set('show_version', false)
            ->call('saveFooter');

        $settings = SiteSetting::current();
        $this->assertSame('Custom Footer', $settings->footer_text);
        $this->assertFalse($settings->show_version);
    }

    public function test_admin_can_save_a_valid_timezone(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('timezone', 'America/New_York')
            ->call('saveTimezone')
            ->assertHasNoErrors();

        $this->assertSame('America/New_York', SiteSetting::current()->timezone);
    }

    public function test_an_invalid_timezone_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('timezone', 'Not/A_Real_Zone')
            ->call('saveTimezone')
            ->assertHasErrors('timezone');
    }

    public function test_system_config_service_applies_the_saved_timezone(): void
    {
        SiteSetting::current()->update(['timezone' => 'Asia/Tokyo']);

        SystemConfigService::apply();

        $this->assertSame('Asia/Tokyo', config('app.timezone'));
        $this->assertSame('Asia/Tokyo', date_default_timezone_get());
    }

    /**
     * Regression: a stray .env value of MAIL_SCHEME=tls made every real SMTP
     * send fail outright ("the tls scheme is not supported") because Symfony
     * Mailer only accepts "smtp" or "smtps" as a transport scheme, never the
     * literal word "tls". Admin-configured SMTP must set a valid scheme
     * itself and never depend on whatever .env happens to have.
     */
    public function test_system_config_service_sets_a_valid_scheme_for_port_587(): void
    {
        config(['mail.mailers.smtp.scheme' => 'tls']); // simulate the bad .env value
        SiteSetting::current()->update(['smtp_host' => 'smtp.gmail.com', 'smtp_port' => 587]);

        SystemConfigService::apply();

        $this->assertSame('smtp', config('mail.mailers.smtp.scheme'));
    }

    public function test_system_config_service_sets_smtps_for_port_465(): void
    {
        SiteSetting::current()->update(['smtp_host' => 'smtp.gmail.com', 'smtp_port' => 465]);

        SystemConfigService::apply();

        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
    }

    // ---- Login lockout ----

    public function test_a_login_is_locked_out_after_the_configured_number_of_failed_attempts(): void
    {
        SiteSetting::current()->update(['login_max_attempts' => 3, 'login_lockout_minutes' => 15]);
        $user = User::factory()->create(['role' => 'buyer', 'password' => bcrypt('correct-password')]);

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('login.post'), ['login' => $user->email, 'password' => 'wrong-password']);
        }

        // A 4th attempt, even with the CORRECT password, should now be blocked.
        $response = $this->post(route('login.post'), ['login' => $user->email, 'password' => 'correct-password']);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_a_successful_login_clears_the_failure_count(): void
    {
        SiteSetting::current()->update(['login_max_attempts' => 3, 'login_lockout_minutes' => 15]);
        $user = User::factory()->create(['role' => 'buyer', 'password' => bcrypt('correct-password')]);

        $this->post(route('login.post'), ['login' => $user->email, 'password' => 'wrong-password']);
        $this->post(route('login.post'), ['login' => $user->email, 'password' => 'correct-password']);

        $this->assertAuthenticatedAs($user);
    }

    // ---- Maintenance mode ----

    public function test_maintenance_mode_blocks_a_non_admin_from_logging_in(): void
    {
        SiteSetting::current()->update(['maintenance_mode' => true]);
        $buyer = User::factory()->create(['role' => 'buyer', 'password' => bcrypt('password')]);

        $response = $this->post(route('login.post'), ['login' => $buyer->email, 'password' => 'password']);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_maintenance_mode_still_allows_an_admin_to_log_in(): void
    {
        SiteSetting::current()->update(['maintenance_mode' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'password' => bcrypt('password')]);

        $response = $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_maintenance_mode_shows_the_maintenance_page_to_a_logged_in_buyer(): void
    {
        SiteSetting::current()->update(['maintenance_mode' => true]);
        $buyer = User::factory()->create(['role' => 'buyer']);

        $response = $this->actingAs($buyer)->get('/');

        $response->assertStatus(503);
        $response->assertSeeText("We'll be right back");
    }

    public function test_maintenance_mode_does_not_block_an_authenticated_admin_browsing_the_site(): void
    {
        SiteSetting::current()->update(['maintenance_mode' => true]);
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
    }

    // ---- SMTP settings ----

    public function test_admin_can_save_smtp_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('smtp_host', 'smtp.gmail.com')
            ->set('smtp_port', 587)
            ->set('smtp_username', 'me@gmail.com')
            ->set('smtp_password', 'app-password-123')
            ->set('smtp_from_address', 'no-reply@smartmarket.ph')
            ->set('smtp_from_name', 'Smart Market')
            ->call('saveSmtp');

        $settings = SiteSetting::current();
        $this->assertSame('smtp.gmail.com', $settings->smtp_host);
        $this->assertSame(587, $settings->smtp_port);
        $this->assertSame('app-password-123', $settings->smtp_password);
    }

    public function test_leaving_the_smtp_password_blank_keeps_the_existing_one(): void
    {
        SiteSetting::current()->update(['smtp_host' => 'smtp.gmail.com', 'smtp_password' => 'original-password']);
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('smtp_host', 'smtp.gmail.com')
            ->set('smtp_password', '') // untouched
            ->call('saveSmtp');

        $this->assertSame('original-password', SiteSetting::current()->smtp_password);
    }

    public function test_sending_a_test_email_uses_the_admins_own_address(): void
    {
        Mail::fake();
        SiteSetting::current()->update(['smtp_host' => 'smtp.gmail.com']);
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@example.com']);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->call('sendTestEmail');

        Mail::assertSent(SmtpTestMail::class, fn ($mail) => $mail->hasTo('admin@example.com'));
    }

    // ---- Admin 2FA ----

    public function test_admin_login_requires_a_2fa_code_when_enabled(): void
    {
        Mail::fake();
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'password' => bcrypt('password')]);

        $response = $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);

        $response->assertRedirect(route('2fa.verify'));
        $this->assertGuest();
        Mail::assertSent(AdminTwoFactorCodeMail::class, fn ($mail) => $mail->hasTo($admin->email));
    }

    public function test_the_2fa_code_goes_to_admin_2fa_email_when_it_is_set(): void
    {
        Mail::fake();
        config(['services.admin_2fa.email' => 'real-inbox@example.com']);
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@smartmarket.ph', 'password' => bcrypt('password')]);

        $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);

        Mail::assertSent(AdminTwoFactorCodeMail::class, fn ($mail) => $mail->hasTo('real-inbox@example.com'));
        Mail::assertNotSent(AdminTwoFactorCodeMail::class, fn ($mail) => $mail->hasTo('admin@smartmarket.ph'));
    }

    public function test_the_correct_2fa_code_completes_login(): void
    {
        Mail::fake();
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'password' => bcrypt('password')]);

        $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);
        $code = \App\Models\AdminTwoFactorCode::where('user_id', $admin->id)->latest()->first()->code;

        $response = $this->post(route('2fa.verify.post'), ['code' => $code]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_the_2fa_email_falls_back_to_the_environment_smtp_when_the_saved_one_fails(): void
    {
        // Active mailer = SMTP details "saved in Admin → Settings" that can't
        // connect; smtp_env = the environment's mailer (array transport here).
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 2],
            'mail.mailers.smtp_env' => ['transport' => 'array', 'host' => 'env-smtp.test'],
        ]);
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'password' => bcrypt('password')]);

        $response = $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);

        $response->assertRedirect(route('2fa.verify'));
        $response->assertSessionHas('status');
        $sent = app('mail.manager')->mailer('smtp_env')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
    }

    public function test_the_admin_recovery_code_completes_2fa_login(): void
    {
        Mail::fake();
        config(['services.admin_2fa.recovery_code' => 'EMERGENCY-CODE-2026']);
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'password' => bcrypt('password')]);

        $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);
        $response = $this->post(route('2fa.verify.post'), ['code' => 'EMERGENCY-CODE-2026']);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_a_recovery_code_shorter_than_12_characters_is_ignored(): void
    {
        Mail::fake();
        config(['services.admin_2fa.recovery_code' => 'short']);
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'password' => bcrypt('password')]);

        $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);
        $response = $this->post(route('2fa.verify.post'), ['code' => 'short']);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_wrong_recovery_code_is_rejected(): void
    {
        Mail::fake();
        config(['services.admin_2fa.recovery_code' => 'EMERGENCY-CODE-2026']);
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'password' => bcrypt('password')]);

        $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);
        $response = $this->post(route('2fa.verify.post'), ['code' => 'EMERGENCY-CODE-2025']);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_wrong_2fa_code_is_rejected(): void
    {
        Mail::fake();
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'password' => bcrypt('password')]);

        $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);
        $response = $this->post(route('2fa.verify.post'), ['code' => '000000']);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_backup_code_can_complete_2fa_login(): void
    {
        Mail::fake();
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'password' => bcrypt('password')]);

        $plainCodes = app(AdminTwoFactorService::class)->regenerateBackupCodes($admin);

        $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);
        $response = $this->post(route('2fa.verify.post'), ['code' => $plainCodes[0]]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        // Used codes can't be reused.
        $this->post(route('logout'));
        SiteSetting::current(); // no-op, just keeping the flow explicit
        $this->assertSame(9, app(AdminTwoFactorService::class)->remainingBackupCodes($admin));
    }

    public function test_regenerating_backup_codes_invalidates_the_old_set(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $service = app(AdminTwoFactorService::class);

        $firstBatch = $service->regenerateBackupCodes($admin);
        $service->regenerateBackupCodes($admin);

        $this->assertFalse($service->verifyBackupCode($admin, $firstBatch[0]));
        $this->assertSame(10, $service->remainingBackupCodes($admin));
    }

    public function test_admin_settings_livewire_regenerate_backup_codes_action(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $component = Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->call('regenerateBackupCodes');

        $this->assertCount(10, $component->get('freshBackupCodes'));
        $this->assertSame(10, AdminMfaBackupCode::where('user_id', $admin->id)->count());
    }

    public function test_a_non_admin_login_is_unaffected_by_admin_2fa_being_enabled(): void
    {
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $buyer = User::factory()->create(['role' => 'buyer', 'password' => bcrypt('password')]);

        $response = $this->post(route('login.post'), ['login' => $buyer->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($buyer);
        $response->assertRedirect(route('buyer.dashboard'));
    }
}
