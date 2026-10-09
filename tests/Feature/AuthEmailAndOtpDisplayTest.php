<?php

namespace Tests\Feature;

use App\Rules\DeliverableEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class AuthEmailAndOtpDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function check(string $email): array
    {
        return Validator::make(['email' => $email], ['email' => ['required', 'email:rfc', new DeliverableEmail()]])->errors()->get('email');
    }

    public function test_common_typos_are_caught_with_a_suggestion(): void
    {
        $this->assertSame([__('auth.email_typo', ['suggestion' => 'ana@gmail.com'])], $this->check('ana@gmial.com'));
        $this->assertSame([__('auth.email_typo', ['suggestion' => 'ana@yahoo.com'])], $this->check('ana@Yahoo.con'));
        $this->assertSame([], $this->check('ana@gmail.com'));
        $this->assertNotEmpty($this->check('not-an-email'));
    }

    public function test_both_registration_forms_mark_email_as_required(): void
    {
        foreach (['register', 'register.seller'] as $route) {
            $html = $this->get(route($route))->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/<input name="email" type="email"[^>]*required/', $html, $route);
            $this->assertStringContainsString(__('auth.registration_email_hint'), $html);
        }
    }

    public function test_the_test_mode_code_stays_on_one_line(): void
    {
        $html = $this->withSession(['otp_dev_code' => '621057', 'otp_login' => ['phone' => '09170000000', 'expires_at' => now()->addMinutes(10)->timestamp]])
            ->get(route('login'))->getContent();

        $this->assertMatchesRegularExpression('/whitespace-nowrap[^>]*>\s*621057/', $html);
    }
}
