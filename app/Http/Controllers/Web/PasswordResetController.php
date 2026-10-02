<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminTwoFactorService;
use App\Services\AuditService;
use App\Services\OtpService;
use App\Services\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Forgot password for every account type (buyer, seller, rider, admin): the
 * user enters their phone or email and gets a 6-digit code.
 *  - Phone: code by SMS (Semaphore).
 *  - Email: code by email (CodeMailer). If the email can't be sent and the
 *    account has a phone number, the SAME code goes by SMS instead, and the
 *    page says so — so a mail outage (or Resend's test-mode limit) doesn't
 *    lock customers out.
 * The identifier being reset lives in the session (not a one-request flash)
 * so a mistyped code shows an error instead of restarting the flow.
 */
class PasswordResetController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $request->validate(['identifier' => 'required|string']);

        $identifier = trim($request->identifier);
        $isEmail = str_contains($identifier, '@');
        $user = $this->findUser($identifier);

        if (! $user) {
            return back()->withInput()->withErrors(['identifier' => __('auth.reset_no_account')]);
        }

        $smsFallbackTo = null;

        if ($isEmail) {
            // Use the stored address so the code record and the final lookup match exactly.
            $identifier = $user->email;
            $result = $this->otp->sendEmail($identifier);

            if (! $result['delivered']) {
                if ($user->phone && app(SmsService::class)->send(
                    $user->phone,
                    "Your Smart Market password reset code is {$result['code']}. It expires in 10 minutes. Never share this code."
                )) {
                    $smsFallbackTo = AdminTwoFactorService::maskedPhone($user->phone);
                    AuditService::log('auth.password_reset_sms_fallback', "Password reset email failed; code sent by SMS instead: {$user->name}", $user);
                } else {
                    return back()->withInput()->withErrors(['identifier' => __('auth.reset_email_failed')]);
                }
            }
        } else {
            $result = $this->otp->send($identifier);
            // Without an SMS key, local development continues (the code is in the
            // otp_codes table); in production the user is told honestly instead
            // of waiting for a text that will never arrive.
            $devMode = empty(config('services.semaphore.key')) && ! app()->isProduction();

            if (! $devMode && ! $result['delivered']) {
                return back()->withInput()->withErrors(['identifier' => __('auth.reset_sms_failed')]);
            }
        }

        session()->put('reset_identifier', $identifier);
        session()->put('reset_channel', $isEmail ? 'email' : 'phone');
        session()->put('reset_sms_fallback_to', $smsFallbackTo);

        return redirect()->route('password.reset.form')->with('otp_sent', true);
    }

    public function showResetForm(): View|RedirectResponse
    {
        if (! session('reset_identifier')) {
            return redirect()->route('password.forgot');
        }

        return view('auth.reset-password');
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'code'     => 'required|string|size:6',
            'password' => ['required', 'string', 'confirmed', Password::default()],
        ]);

        $identifier = session('reset_identifier');

        if (! $identifier) {
            return redirect()->route('password.forgot')->withErrors(['identifier' => __('auth.reset_session_expired')]);
        }

        $isEmail = str_contains($identifier, '@');
        $code = preg_replace('/\D/', '', $request->code);

        $verified = $isEmail
            ? $this->otp->verifyEmail($identifier, $code)
            : $this->otp->verify($identifier, $code);

        if (! $verified) {
            return back()->withErrors(['code' => __('auth.reset_invalid_code')]);
        }

        $user = $this->findUser($identifier);

        if (! $user) {
            return redirect()->route('password.forgot')->withErrors(['identifier' => __('auth.reset_no_account')]);
        }

        $user->update(['password' => Hash::make($request->password)]);
        session()->forget(['reset_identifier', 'reset_channel', 'reset_sms_fallback_to']);
        AuditService::log('auth.password_reset', "Password reset with a {$this->channelName($isEmail)} code: {$user->name}", $user);

        return redirect()->route('login')->with('status', __('auth.reset_success'));
    }

    /**
     * Email: case-insensitive. Phone: accepts 09…, +639… or 639… whichever way
     * it was stored at registration.
     */
    private function findUser(string $identifier): ?User
    {
        if (str_contains($identifier, '@')) {
            return User::whereRaw('LOWER(email) = ?', [mb_strtolower($identifier)])->first();
        }

        $digits = preg_replace('/\D/', '', $identifier);
        $local = preg_replace('/^63/', '0', $digits);           // 0917…
        $variants = array_unique([$identifier, $digits, $local, '+63' . substr($local, 1), '63' . substr($local, 1)]);

        return User::whereIn('phone', $variants)->first();
    }

    private function channelName(bool $isEmail): string
    {
        return $isEmail ? 'email' : 'SMS';
    }
}
