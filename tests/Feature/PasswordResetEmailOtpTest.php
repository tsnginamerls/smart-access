<?php

namespace Tests\Feature;

use App\Mail\PasswordResetCodeMail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Forgot-password previously only accepted a phone number and sent the code
 * via Semaphore SMS. It now also accepts an email address and sends the code
 * via SMTP (Brevo in production) — this is the email side of that flow.
 * OtpCode rows are shared between both channels (nullable phone/email, never
 * both set on the same row — see the 2026_09_26 migration).
 */
class PasswordResetEmailOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_requesting_a_reset_by_email_sends_a_code_and_stores_it_against_the_email(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'buyer@example.com']);

        $response = $this->post(route('password.forgot.send'), ['identifier' => 'buyer@example.com']);

        $response->assertRedirect(route('password.reset.form'));
        $response->assertSessionHas('reset_identifier', 'buyer@example.com');
        $response->assertSessionHas('reset_channel', 'email');
        Mail::assertSent(PasswordResetCodeMail::class);
        $this->assertSame(1, OtpCode::where('email', 'buyer@example.com')->whereNull('phone')->count());
    }

    public function test_full_email_reset_flow_lets_the_user_log_in_with_the_new_password(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'buyer2@example.com', 'password' => Hash::make('old-password')]);

        $this->post(route('password.forgot.send'), ['identifier' => 'buyer2@example.com']);
        $code = OtpCode::where('email', 'buyer2@example.com')->latest()->first()->code;

        $response = $this->post(route('password.reset'), [
            'identifier'            => 'buyer2@example.com',
            'code'                  => $code,
            'password'              => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_reset_by_email_rejects_an_unknown_email(): void
    {
        Mail::fake();

        $response = $this->post(route('password.forgot.send'), ['identifier' => 'nobody@example.com']);

        $response->assertSessionHasErrors('identifier');
        Mail::assertNothingSent();
    }

    public function test_reset_by_email_rejects_the_wrong_code(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'buyer3@example.com']);
        $this->post(route('password.forgot.send'), ['identifier' => 'buyer3@example.com']);

        $response = $this->post(route('password.reset'), [
            'identifier'            => 'buyer3@example.com',
            'code'                  => '000000',
            'password'              => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertSessionHasErrors('code');
    }

    public function test_reset_by_email_shows_an_error_when_smtp_fails_to_send(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new \RuntimeException('SMTP connection refused'));
        User::factory()->create(['email' => 'buyer4@example.com']);

        $response = $this->post(route('password.forgot.send'), ['identifier' => 'buyer4@example.com']);

        $response->assertSessionHasErrors('identifier');
        $response->assertSessionMissing('otp_sent');
    }

    public function test_phone_based_reset_still_works_unaffected_by_the_email_channel(): void
    {
        $user = User::factory()->create(['phone' => '09171234599', 'password' => Hash::make('old-password')]);

        $this->post(route('password.forgot.send'), ['identifier' => '09171234599']);
        $code = OtpCode::where('phone', '09171234599')->latest()->first()->code;

        $response = $this->post(route('password.reset'), [
            'identifier'            => '09171234599',
            'code'                  => $code,
            'password'              => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }
}
