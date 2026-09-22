<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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
            'phone' => 'required|string',
        ]);

        $phone = $request->phone;
        $user = User::where('phone', $phone)
            ->orWhere('phone', preg_replace('/^0/', '+63', $phone))
            ->orWhere('phone', preg_replace('/^0/', '63', $phone))
            ->first();

        if (! $user) {
            return back()->withErrors(['phone' => 'No account found with that phone number.']);
        }

        $result = $this->otp->send($phone);
        $devMode = empty(config('services.semaphore.key'));

        if (! $devMode && ! $result['delivered']) {
            return back()->withErrors(['phone' => 'Could not send the OTP text right now. Please try again in a moment.']);
        }

        return redirect()->route('password.reset.form')
            ->with('reset_phone', $phone)
            ->with('otp_sent', true);
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        if (! session('reset_phone')) {
            return redirect()->route('password.forgot');
        }
        return view('auth.reset-password');
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'phone'                 => 'required|string',
            'code'                  => 'required|string|size:6',
            'password'              => 'required|string|min:8|confirmed',
        ]);

        $phone = $request->phone;

        if (! $this->otp->verify($phone, $request->code)) {
            return back()->withErrors(['code' => 'Invalid or expired OTP code.'])->withInput();
        }

        $user = User::where('phone', $phone)->first();

        if (! $user) {
            return back()->withErrors(['phone' => 'Account not found.']);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return redirect()->route('login')
            ->with('status', 'Password reset successfully. You can now log in with your new password.');
    }
}
