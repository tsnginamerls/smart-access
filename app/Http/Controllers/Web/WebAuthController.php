<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Seller;
use App\Models\User;
use App\Services\AuditService;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class WebAuthController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function loginPost(Request $request)
    {
        $data = $request->validate([
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['login'])
            ->orWhere('phone', $data['login'])
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['login' => 'Invalid credentials.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        AuditService::log('auth.login', "User logged in: {$user->name} ({$user->role})", $user);

        return $this->redirectByRole($user);
    }

    public function registerPost(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'phone'       => 'required|string|unique:users,phone',
            'email'       => 'nullable|email|unique:users,email',
            'password'    => 'required|string|min:8|confirmed',
            'role'        => 'required|in:buyer,seller',
            'barangay_id' => 'nullable|exists:barangays,id',
            'avatar'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $user = User::create([
            'name'        => $data['name'],
            'phone'       => $data['phone'],
            'email'       => $data['email'] ?? null,
            'password'    => $data['password'],
            'role'        => $data['role'],
            'barangay_id' => $data['barangay_id'] ?? null,
            'avatar'      => $request->hasFile('avatar')
                                 ? $request->file('avatar')->store('avatars', 'public')
                                 : null,
        ]);

        if ($user->isSeller()) {
            Seller::create(['user_id' => $user->id]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectByRole($user);
    }

    public function registerSellerPost(Request $request)
    {
        $data = $request->validate([
            'name'                   => 'required|string|max:255',
            'phone'                  => 'required|string|unique:users,phone',
            'password'               => 'required|string|min:8|confirmed',
            'barangay_id'            => 'required|exists:barangays,id',
            'business_name'          => 'required|string|max:255',
            'bio'                    => 'required|string|max:1000',
            'latitude'               => 'required|numeric',
            'longitude'              => 'required|numeric',
            'address'                => 'required|string|max:500',
            'avatar'                 => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'dti_cert'               => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'sanitary_permit'        => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'barangay_clearance'     => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
        ]);

        $user = User::create([
            'name'        => $data['name'],
            'phone'       => $data['phone'],
            'password'    => $data['password'],
            'role'        => 'seller',
            'barangay_id' => $data['barangay_id'] ?? null,
            'avatar'      => $request->hasFile('avatar')
                                 ? $request->file('avatar')->store('avatars', 'public')
                                 : null,
        ]);

        Seller::create([
            'user_id'                 => $user->id,
            'business_name'           => $data['business_name'] ?? null,
            'bio'                     => $data['bio'] ?? null,
            'latitude'                => $data['latitude'] ?? null,
            'longitude'               => $data['longitude'] ?? null,
            'address'                 => $data['address'] ?? null,
            'dti_cert_path'           => $request->hasFile('dti_cert')
                                            ? $request->file('dti_cert')->store('sellers/docs', 'public')
                                            : null,
            'sanitary_permit_path'    => $request->hasFile('sanitary_permit')
                                            ? $request->file('sanitary_permit')->store('sellers/docs', 'public')
                                            : null,
            'barangay_clearance_path' => $request->hasFile('barangay_clearance')
                                            ? $request->file('barangay_clearance')->store('sellers/docs', 'public')
                                            : null,
        ]);

        AuditService::log('auth.register', "New seller registered: {$user->name} (phone: {$user->phone})", $user);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('seller.pending');
    }

    public function otpSendPost(Request $request)
    {
        $request->validate(['phone' => 'required|string']);

        $code = $this->otp->send($request->phone);

        $flash = [
            'otp_sent'  => true,
            'otp_phone' => $request->phone,
        ];

        // When no Semaphore key, try email delivery instead
        if (empty(config('services.semaphore.key'))) {
            $user = User::where('phone', $request->phone)->first();

            if ($user && $user->email && config('mail.default') === 'smtp') {
                try {
                    \Illuminate\Support\Facades\Mail::send([], [], function ($m) use ($user, $code) {
                        $m->to($user->email, $user->name)
                          ->subject('Your Smart Market OTP Code')
                          ->html(
                              '<div style="font-family:sans-serif;max-width:400px;margin:0 auto;padding:32px;">'
                              . '<div style="background:#ea580c;color:white;text-align:center;padding:20px;border-radius:12px 12px 0 0;">'
                              . '<h2 style="margin:0;">Smart Market</h2></div>'
                              . '<div style="background:#fff;border:1px solid #e7e5e4;border-top:none;padding:32px;border-radius:0 0 12px 12px;text-align:center;">'
                              . '<p style="color:#57534e;margin-top:0;">Hello ' . htmlspecialchars($user->name) . ', your OTP login code is:</p>'
                              . '<div style="font-size:40px;font-weight:900;letter-spacing:10px;color:#ea580c;margin:24px 0;">' . $code . '</div>'
                              . '<p style="color:#a8a29e;font-size:13px;">Valid for 10 minutes. Do not share this code with anyone.</p>'
                              . '</div></div>'
                          );
                    });
                    $flash['otp_email_sent'] = true;
                    $atPos   = strpos($user->email, '@');
                    $visible = min(3, $atPos);
                    $flash['otp_email_hint'] = substr($user->email, 0, $visible)
                        . str_repeat('*', max(0, $atPos - $visible))
                        . substr($user->email, $atPos);
                } catch (\Throwable $e) {
                    // Email failed — fall back to showing code on screen
                    $flash['otp_dev_code'] = $code;
                }
            } else {
                // No email on file or mail not configured — show on screen
                $flash['otp_dev_code'] = $code;
            }
        }

        return back()->with($flash);
    }

    public function otpVerifyPost(Request $request)
    {
        $data = $request->validate([
            'phone' => 'required|string',
            'code'  => 'required|string|size:6',
        ]);

        if (! $this->otp->verify($data['phone'], $data['code'])) {
            throw ValidationException::withMessages(['code' => 'Invalid or expired OTP.']);
        }

        $user = User::where('phone', $data['phone'])->first();

        if (! $user) {
            return redirect()->route('register')->withErrors(['phone' => 'No account found. Please register first.']);
        }

        $user->update(['phone_verified_at' => now()]);
        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectByRole($user);
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            AuditService::log('auth.logout', "User logged out: {$user->name} ({$user->role})", $user);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    private function redirectByRole(User $user)
    {
        if ($user->role === 'seller') {
            $approved = $user->seller?->lgu_verified ?? false;
            return redirect()->route($approved ? 'seller.dashboard' : 'seller.pending');
        }

        return match ($user->role) {
            'admin'  => redirect()->route('admin.dashboard'),
            default  => redirect()->route('buyer.dashboard'),
        };
    }
}
