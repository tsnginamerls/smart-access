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
     * Regression: an in-app SMTP form used to override the environment's
     * MAIL_* settings (old Brevo details kept replacing the working Gmail
     * ones). Mail settings must come only from the environment now.
     */
    public function test_system_config_service_never_touches_the_mail_settings(): void
    {
        config(['mail.mailers.smtp.host' => 'smtp.gmail.com', 'mail.mailers.smtp.username' => 'me@gmail.com']);

        SystemConfigService::apply();

        $this->assertSame('smtp.gmail.com', config('mail.mailers.smtp.host'));
        $this->assertSame('me@gmail.com', config('mail.mailers.smtp.username'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('site_settings', 'smtp_host'));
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

    // ---- Email (read-only; settings come from the environment) ----

    public function test_the_settings_page_shows_the_mail_server_but_never_the_password(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.username' => 'me@gmail.com',
            'mail.mailers.smtp.password' => 'super-secret-app-password',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->assertSee('smtp.gmail.com')
            ->assertSee('Configured')
            ->assertDontSee('super-secret-app-password');
    }

    public function test_the_settings_page_shows_resend_without_exposing_the_api_key(): void
    {
        config(['mail.default' => 'resend', 'services.resend.key' => 're_secret_api_key_123']);
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->assertSee('Resend API (HTTPS)')
            ->assertSee('Configured')
            ->assertDontSee('re_secret_api_key_123');
    }

    public function test_the_2fa_page_opens_on_the_recovery_tab_and_accepts_long_codes_when_email_fails(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->withSession(['pending_2fa_user_id' => $admin->id, 'error' => 'Could not email a login code right now.'])
            ->get(route('2fa.verify'));

        $response->assertOk();
        $response->assertSee("mode: 'recovery'", false);
        $response->assertSee('maxlength="255"', false);
        $response->assertDontSee('ADMIN_RECOVERY_CODE');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('locales')]
    public function test_the_2fa_page_never_reveals_how_recovery_or_backup_codes_work(string $locale): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->withSession(['pending_2fa_user_id' => $admin->id, 'locale' => $locale])
            ->get(route('2fa.verify'));

        $response->assertOk();
        $response->assertSee(__('auth.twofa_recovery_label', [], $locale));
        $response->assertDontSee('Render');
        $response->assertDontSee('ADMIN_RECOVERY_CODE');
        $response->assertDontSee('XXXX-XXXX');
        $response->assertDontSee('Admin → Settings');
    }

    public static function locales(): array
    {
        return ['english' => ['en'], 'bisaya' => ['bsy']];
    }

    public function test_sending_a_test_email_uses_the_admins_own_address(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@example.com']);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->call('sendTestEmail');

        Mail::assertSent(SmtpTestMail::class, fn ($mail) => $mail->hasTo('admin@example.com'));
    }

    public function test_the_test_email_goes_to_admin_2fa_email_when_it_is_set(): void
    {
        Mail::fake();
        config(['services.admin_2fa.email' => 'real-inbox@example.com']);
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@smartmarket.ph']);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->call('sendTestEmail');

        Mail::assertSent(SmtpTestMail::class, fn ($mail) => $mail->hasTo('real-inbox@example.com'));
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

    public function test_quotes_or_spaces_pasted_around_admin_2fa_email_are_ignored(): void
    {
        Mail::fake();
        config(['services.admin_2fa.email' => ' "real-inbox@example.com" ']);
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@smartmarket.ph', 'password' => bcrypt('password')]);

        $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);

        Mail::assertSent(AdminTwoFactorCodeMail::class, fn ($mail) => $mail->hasTo('real-inbox@example.com'));
    }

    public function test_an_admin_2fa_email_that_is_not_an_address_falls_back_to_the_admins_own_email(): void
    {
        config(['services.admin_2fa.email' => 'not an email']);
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@smartmarket.ph']);

        $this->assertSame('admin@smartmarket.ph', AdminTwoFactorService::deliveryAddress($admin));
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

    public function test_a_failed_2fa_email_shows_an_honest_error_and_logs_the_smtp_server(): void
    {
        // An SMTP server that can't be reached.
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 2],
        ]);
        \Illuminate\Support\Facades\Log::spy();
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'password' => bcrypt('password')]);

        $response = $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);

        $response->assertRedirect(route('2fa.verify'));
        $response->assertSessionHas('error');
        \Illuminate\Support\Facades\Log::shouldHaveReceived('error')
            ->withArgs(fn ($message) => str_contains($message, 'Admin 2FA email') && str_contains($message, '127.0.0.1'));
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
