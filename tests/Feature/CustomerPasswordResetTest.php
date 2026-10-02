<?php

namespace Tests\Feature;

use App\Mail\PasswordResetCodeMail;
use App\Models\AuditLog;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Forgot password works for customers (buyers and sellers), not just admins:
 * case-insensitive email, any stored phone format, an SMS fallback when the
 * email can't be sent, and a mistyped code doesn't restart the flow.
 */
class CustomerPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'Fresh-pass-2026';

    private function resetWith(string $code)
    {
        return $this->post(route('password.reset'), [
            'code' => $code,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ]);
    }

    private function breakEmail(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 2],
        ]);
    }

    public function test_a_buyer_can_reset_their_password_by_email(): void
    {
        Mail::fake();
        $buyer = User::factory()->create(['role' => 'buyer', 'email' => 'juan@example.com']);

        $this->post(route('password.forgot.send'), ['identifier' => 'juan@example.com'])
            ->assertRedirect(route('password.reset.form'));
        Mail::assertSent(PasswordResetCodeMail::class, fn ($m) => $m->hasTo('juan@example.com'));

        $code = OtpCode::where('email', 'juan@example.com')->latest()->first()->code;
        $this->resetWith($code)->assertRedirect(route('login'));

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $buyer->fresh()->password));
    }

    public function test_a_seller_can_reset_their_password_by_email(): void
    {
        Mail::fake();
        $seller = User::factory()->create(['role' => 'seller', 'email' => 'shop@example.com']);

        $this->post(route('password.forgot.send'), ['identifier' => 'shop@example.com']);
        $code = OtpCode::where('email', 'shop@example.com')->latest()->first()->code;

        $this->resetWith($code)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $seller->fresh()->password));
    }

    public function test_the_email_match_ignores_capital_letters(): void
    {
        Mail::fake();
        User::factory()->create(['role' => 'buyer', 'email' => 'marknantes632@gmail.com']);

        $this->post(route('password.forgot.send'), ['identifier' => 'Marknantes632@Gmail.com'])
            ->assertRedirect(route('password.reset.form'))
            ->assertSessionHas('reset_identifier', 'marknantes632@gmail.com');

        Mail::assertSent(PasswordResetCodeMail::class, fn ($m) => $m->hasTo('marknantes632@gmail.com'));
    }

    public function test_when_the_email_fails_the_code_goes_by_sms_and_still_works(): void
    {
        $this->breakEmail();
        config(['services.semaphore.key' => 'test-key']);
        Http::fake(['api.semaphore.co/*' => Http::response(['status' => 'success'], 200)]);
        $buyer = User::factory()->create(['role' => 'buyer', 'email' => 'juan@example.com', 'phone' => '09171234567']);

        $this->post(route('password.forgot.send'), ['identifier' => 'juan@example.com'])
            ->assertRedirect(route('password.reset.form'))
            ->assertSessionHas('reset_sms_fallback_to', '•••• 4567');

        $code = OtpCode::where('email', 'juan@example.com')->latest()->first()->code;
        Http::assertSent(fn ($r) => str_contains($r['message'], $code));
        $this->assertTrue(AuditLog::where('action', 'auth.password_reset_sms_fallback')->exists());

        $this->resetWith($code)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $buyer->fresh()->password));
    }

    public function test_an_honest_error_when_the_email_fails_and_there_is_no_phone(): void
    {
        $this->breakEmail();
        User::factory()->create(['role' => 'buyer', 'email' => 'juan@example.com', 'phone' => null]);

        $this->post(route('password.forgot.send'), ['identifier' => 'juan@example.com'])
            ->assertSessionHasErrors('identifier');
    }

    public function test_a_wrong_code_shows_an_error_instead_of_restarting(): void
    {
        Mail::fake();
        User::factory()->create(['role' => 'buyer', 'email' => 'juan@example.com']);
        $this->post(route('password.forgot.send'), ['identifier' => 'juan@example.com']);
        $this->get(route('password.reset.form'))->assertOk();

        $this->from(route('password.reset.form'))->resetWith('000000')
            ->assertRedirect(route('password.reset.form'))
            ->assertSessionHasErrors('code');

        // Still on the reset page, not sent back to "Forgot password".
        $this->get(route('password.reset.form'))->assertOk();
    }

    public function test_a_phone_saved_as_plus_63_can_be_reset_by_typing_09(): void
    {
        config(['services.semaphore.key' => 'test-key']);
        Http::fake(['api.semaphore.co/*' => Http::response(['status' => 'success'], 200)]);
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '+639171234567']);

        $this->post(route('password.forgot.send'), ['identifier' => '09171234567'])
            ->assertRedirect(route('password.reset.form'));
        $code = OtpCode::where('phone', '09171234567')->latest()->first()->code;

        $this->resetWith($code)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $buyer->fresh()->password));
    }

    public function test_in_production_without_an_sms_key_the_user_is_told_it_failed(): void
    {
        config(['services.semaphore.key' => '']);
        $this->app['env'] = 'production';
        User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);

        // Production re-enables request-forgery checks even in tests; this test is
        // only about the SMS message, so skip middleware for this one request.
        $response = $this->withoutMiddleware()
            ->post(route('password.forgot.send'), ['identifier' => '09171234567']);

        // Sent back with an error instead of on to the code-entry page.
        $this->assertNotSame(route('password.reset.form'), $response->headers->get('Location'));
        $response->assertSessionMissing('reset_identifier');
    }

    public function test_messages_are_translated_to_bisaya(): void
    {
        $this->withSession(['locale' => 'bsy'])
            ->post(route('password.forgot.send'), ['identifier' => 'nobody@example.com'])
            ->assertSessionHasErrors(['identifier' => __('auth.reset_no_account', [], 'bsy')]);
    }
}
