<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'identifier' => 'required|string',
        ]);

        $identifier = trim($request->identifier);
        $isEmail = str_contains($identifier, '@');

        $user = $isEmail
            ? User::where('email', $identifier)->first()
            : User::where('phone', $identifier)
                ->orWhere('phone', preg_replace('/^0/', '+63', $identifier))
                ->orWhere('phone', preg_replace('/^0/', '63', $identifier))
                ->first();

        if (! $user) {
            return back()->withErrors(['identifier' => 'No account found with that phone number or email.']);
        }

        if ($isEmail) {
            $result = $this->otp->sendEmail($user->email);

            // Unlike the SMS path there's no "dev mode" concept here — a
            // misconfigured/absent SMTP mailer just fails the send, same as
            // the existing admin-2FA email flow, so we always tell the user
            // honestly rather than pretending it went out.
            if (! $result['delivered']) {
                return back()->withErrors(['identifier' => 'Could not send the reset email right now. Please try again in a moment.']);
            }
        } else {
            $result = $this->otp->send($identifier);
            $devMode = empty(config('services.semaphore.key'));

            if (! $devMode && ! $result['delivered']) {
                return back()->withErrors(['identifier' => 'Could not send the OTP text right now. Please try again in a moment.']);
            }
        }

        return redirect()->route('password.reset.form')
            ->with('reset_identifier', $identifier)
            ->with('reset_channel', $isEmail ? 'email' : 'phone')
            ->with('otp_sent', true);
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        if (! session('reset_identifier')) {
            return redirect()->route('password.forgot');
        }
        return view('auth.reset-password');
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'identifier' => 'required|string',
            'code'       => 'required|string|size:6',
            'password'   => ['required', 'string', 'confirmed', Password::default()],
        ]);

        $identifier = $request->identifier;
        $isEmail = str_contains($identifier, '@');

        $verified = $isEmail
            ? $this->otp->verifyEmail($identifier, $request->code)
            : $this->otp->verify($identifier, $request->code);

        if (! $verified) {
            return back()->withErrors(['code' => 'Invalid or expired OTP code.'])->withInput();
        }

        $user = $isEmail
            ? User::where('email', $identifier)->first()
            : User::where('phone', $identifier)->first();

        if (! $user) {
            return back()->withErrors(['identifier' => 'Account not found.']);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return redirect()->route('login')
            ->with('status', 'Password reset successfully. You can now log in with your new password.');
    }
}
