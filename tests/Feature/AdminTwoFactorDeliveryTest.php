<?php

namespace Tests\Feature;

use App\Livewire\AdminSettings;
use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AdminTwoFactorService;
use App\Services\SystemHealthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Admin 2FA must never lock every admin out: SMS fallback when email fails,
 * an explicit "text me" option, a guard against turning 2FA on unsafely, and
 * a server-side emergency switch.
 */
class AdminTwoFactorDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $attrs = []): User
    {
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);

        return User::factory()->create(array_merge(['role' => 'admin', 'password' => bcrypt('password')], $attrs));
    }

    private function breakEmail(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 2],
        ]);
    }

    private function workingSms(): void
    {
        config(['services.semaphore.key' => 'test-key']);
        Http::fake(['api.semaphore.co/*' => Http::response(['status' => 'success'], 200)]);
    }

    public function test_the_code_falls_back_to_sms_when_the_email_fails(): void
    {
        $this->breakEmail();
        $this->workingSms();
        $admin = $this->admin(['phone' => '09171234567']);

        $response = $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);

        $response->assertRedirect(route('2fa.verify'));
        $response->assertSessionHas('status', fn ($msg) => str_contains($msg, 'SMS') && str_contains($msg, '4567'));
        Http::assertSent(fn ($request) => str_contains($request['message'], 'admin login code'));
        $this->assertTrue(AuditLog::where('action', 'auth.2fa_sms_fallback')->exists());
    }

    public function test_the_sms_code_can_complete_login(): void
    {
        $this->breakEmail();
        $this->workingSms();
        $admin = $this->admin(['phone' => '09171234567']);

        $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);
        $code = \App\Models\AdminTwoFactorCode::where('user_id', $admin->id)->latest()->first()->code;

        $this->post(route('2fa.verify.post'), ['code' => $code])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_an_honest_error_is_shown_when_both_email_and_sms_fail(): void
    {
        $this->breakEmail();
        config(['services.semaphore.key' => '']); // SMS not configured
        $admin = $this->admin(['phone' => '09171234567']);

        $response = $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);

        $response->assertSessionHas('error', fn ($msg) => str_contains($msg, 'recovery code'));
    }

    public function test_text_me_sends_the_code_by_sms_without_trying_email(): void
    {
        Mail::fake();
        $this->workingSms();
        $admin = $this->admin(['phone' => '09171234567']);
        $this->post(route('login.post'), ['login' => $admin->email, 'password' => 'password']);
        Http::fake(['api.semaphore.co/*' => Http::response(['status' => 'success'], 200)]); // reset recorded requests

        $response = $this->post(route('2fa.resend-sms'));

        $response->assertSessionHas('status', fn ($msg) => str_contains($msg, 'SMS'));
        Http::assertSentCount(1);
    }

    public function test_the_2fa_page_offers_text_me_only_when_the_admin_has_a_phone(): void
    {
        $withPhone = $this->admin(['phone' => '09171234567']);
        $this->withSession(['pending_2fa_user_id' => $withPhone->id, 'locale' => 'en'])->get(route('2fa.verify'))
            ->assertSee('Text me (•••• 4567)')
            ->assertSee("Didn't get a code?");

        $noPhone = User::factory()->create(['role' => 'admin', 'phone' => null]);
        $this->withSession(['pending_2fa_user_id' => $noPhone->id, 'locale' => 'en'])->get(route('2fa.verify'))
            ->assertDontSee('Text me');
    }

    public function test_the_2fa_page_is_translated_when_bisaya_is_selected(): void
    {
        $admin = $this->admin(['phone' => '09171234567']);

        $this->withSession(['pending_2fa_user_id' => $admin->id, 'locale' => 'bsy'])->get(route('2fa.verify'))
            ->assertSee('Kumpirmaha nga ikaw kini')
            ->assertSee('I-text ko (•••• 4567)')
            ->assertDontSee("Verify it's you");

        $this->withSession(['pending_2fa_user_id' => $admin->id, 'locale' => 'en'])->get(route('2fa.verify'))
            ->assertSee("Verify it's you")
            ->assertDontSee('Kumpirmaha nga ikaw kini');
    }

    public function test_turning_2fa_on_is_refused_until_email_is_tested_and_backup_codes_exist(): void
    {
        SiteSetting::current()->update(['admin_2fa_enabled' => false]);
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('admin_2fa_enabled', true)
            ->call('saveTwoFactorToggle')
            ->assertSet('admin_2fa_enabled', false);

        $this->assertFalse(SiteSetting::current()->admin_2fa_enabled);
    }

    public function test_turning_2fa_on_works_after_a_successful_test_email_and_backup_codes(): void
    {
        Mail::fake();
        SiteSetting::current()->update(['admin_2fa_enabled' => false]);
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->call('sendTestEmail')
            ->call('regenerateBackupCodes')
            ->set('admin_2fa_enabled', true)
            ->call('saveTwoFactorToggle')
            ->assertSet('admin_2fa_enabled', true);

        $this->assertTrue(SiteSetting::current()->admin_2fa_enabled);
    }

    public function test_turning_2fa_off_is_always_allowed(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('admin_2fa_enabled', false)
            ->call('saveTwoFactorToggle');

        $this->assertFalse(SiteSetting::current()->admin_2fa_enabled);
    }

    public function test_the_emergency_command_turns_2fa_off_and_audit_logs_it(): void
    {
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);

        $this->artisan('admin:2fa-disable')->assertSuccessful();

        $this->assertFalse(SiteSetting::current()->admin_2fa_enabled);
        $this->assertTrue(AuditLog::where('action', 'settings.2fa_disabled')->exists());
    }

    public function test_system_health_reports_a_failed_email_send(): void
    {
        $this->breakEmail();
        config(['mail.mailers.smtp.username' => 'me@example.com', 'mail.mailers.smtp.password' => 'x']);
        \App\Services\CodeMailer::send('someone@example.com', new \App\Mail\SmtpTestMail(), 'Settings test');

        $mail = collect(SystemHealthService::checks())->first(fn ($c) => str_starts_with($c['label'], 'Email'));

        $this->assertSame('error', $mail['status']);
        $this->assertStringContainsString('FAILED', $mail['detail']);
    }

    public function test_masked_phone_shows_only_the_last_four_digits(): void
    {
        $this->assertSame('•••• 4567', AdminTwoFactorService::maskedPhone('0917-123-4567'));
        $this->assertNull(AdminTwoFactorService::maskedPhone(null));
    }
}
