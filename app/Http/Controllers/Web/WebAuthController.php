<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Mail\BuyerRegistrationReceived;
use App\Mail\SellerRegistrationReceived;
use App\Models\Seller;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AdminTwoFactorService;
use App\Services\AuditService;
use App\Services\LoginLockoutService;
use App\Services\MailNotifier;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class WebAuthController extends Controller
{
    public function __construct(
        private OtpService $otp,
        private LoginLockoutService $lockout,
        private AdminTwoFactorService $twoFactor,
    ) {}

    public function loginPost(Request $request)
    {
        $data = $request->validate([
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        $ip = $request->ip();

        if ($this->lockout->isLockedOut($data['login'], $ip)) {
            throw ValidationException::withMessages([
                'login' => "Too many failed attempts. Try again in {$this->lockout->minutesRemaining($data['login'], $ip)} minute(s).",
            ]);
        }

        try {
            $user = User::where('email', $data['login'])
                ->orWhere('phone', $data['login'])
                ->first();

            if (! $user || ! Hash::check($data['password'], $user->password)) {
                $this->lockout->recordFailure($data['login'], $ip);
                throw ValidationException::withMessages(['login' => 'Invalid credentials.']);
            }

            $this->lockout->clear($data['login'], $ip);

            $settings = SiteSetting::current();

            // Maintenance mode: only admins may actually sign in while it's
            // on (MaintenanceModeMiddleware handles blocking everything
            // else for a non-admin who's already logged in).
            if ($settings->maintenance_mode && ! $user->isAdmin()) {
                throw ValidationException::withMessages([
                    'login' => 'Smart Market is temporarily under maintenance. Please try again later.',
                ]);
            }

            if ($settings->admin_2fa_enabled && $user->isAdmin()) {
                $request->session()->put('pending_2fa_user_id', $user->id);
                $request->session()->put('pending_2fa_remember', $request->boolean('remember'));

                return $this->redirectWithDeliveryResult($user, $this->twoFactor->sendCode($user));
            }

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            AuditService::log('auth.login', "User logged in: {$user->name} ({$user->role})", $user);

            return $this->redirectByRole($user);
        } catch (ValidationException $e) {
            throw $e; // let the framework handle validation errors normally
        } catch (\Throwable $e) {
            Log::error('Login failed: ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'login' => $data['login'] ?? null,
            ]);
            return redirect()->route('login')
                ->withErrors(['login' => 'Login failed (' . class_basename($e) . '). Please try again.']);
        }
    }

    public function twoFactorVerifyForm(Request $request)
    {
        $user = User::find($request->session()->get('pending_2fa_user_id'));

        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.two-factor', [
            'maskedPhone' => AdminTwoFactorService::maskedPhone($user->phone),
        ]);
    }

    public function twoFactorVerifyPost(Request $request)
    {
        $data = $request->validate(['code' => 'required|string']);

        $userId = $request->session()->get('pending_2fa_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user) {
            return redirect()->route('login')->withErrors(['code' => 'Your session expired. Please log in again.']);
        }

        $code = trim($data['code']);
        $digits = preg_replace('/[^0-9]/', '', $code);
        $usedRecovery = false;

        if (strlen($digits) === 6 && strlen($code) <= 7) {
            $verified = $this->twoFactor->verifyCode($user, $digits);
        } elseif ($this->twoFactor->verifyRecoveryCode($code)) {
            $verified = $usedRecovery = true;
        } else {
            $verified = $this->twoFactor->verifyBackupCode($user, $code);
        }

        if (! $verified) {
            return back()->withErrors(['code' => 'Invalid or expired code.']);
        }

        if ($usedRecovery) {
            AuditService::log('auth.2fa_recovery_code', "Admin signed in with the ADMIN_RECOVERY_CODE emergency code: {$user->name}", $user);
        }

        $remember = $request->session()->pull('pending_2fa_remember', false);
        $request->session()->forget('pending_2fa_user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        AuditService::log('auth.login', "User logged in: {$user->name} ({$user->role})", $user);

        return $this->redirectByRole($user);
    }

    public function twoFactorResendPost(Request $request)
    {
        return $this->resendTwoFactorCode($request, smsOnly: false);
    }

    /** "Send by SMS instead" on the 2FA page. */
    public function twoFactorResendSmsPost(Request $request)
    {
        return $this->resendTwoFactorCode($request, smsOnly: true);
    }

    private function resendTwoFactorCode(Request $request, bool $smsOnly)
    {
        $userId = $request->session()->get('pending_2fa_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user) {
            return redirect()->route('login');
        }

        return $this->redirectWithDeliveryResult($user, $this->twoFactor->sendCode($user, $smsOnly));
    }

    /** Tells the admin honestly where the code went, or that it couldn't be sent. */
    private function redirectWithDeliveryResult(User $user, ?string $channel)
    {
        $redirect = redirect()->route('2fa.verify')->with('code_sent_at', now()->timestamp);

        return match ($channel) {
            AdminTwoFactorService::CHANNEL_EMAIL => $redirect->with('status', 'A login code was emailed to you.'),
            AdminTwoFactorService::CHANNEL_SMS   => $redirect->with('status', 'A login code was sent by SMS to ' . (AdminTwoFactorService::maskedPhone($user->phone) ?? 'your phone') . '.'),
            default => $redirect->with('error', 'We couldn\'t send a login code right now. Use your recovery code or a backup code below, or try again shortly.'),
        };
    }

    public function registerPost(Request $request)
    {
        try {
            $data = $request->validate([
                'name'        => 'required|string|max:255',
                'phone'       => 'required|string|unique:users,phone',
                'email'       => 'nullable|email|unique:users,email',
                'password'    => ['required', 'string', 'confirmed', Password::default()],
                'role'        => 'required|in:buyer,seller',
                'avatar'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'id_type'          => 'required|in:' . implode(',', array_keys(User::ID_TYPES)),
                'id_number'        => 'required|string|max:50',
                'id_document'      => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'id_document_back' => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'selfie'           => 'required|image|mimes:jpeg,png,jpg|max:5120',
                // Delivery address — every account gets a saved default,
                // reusable (and editable) at checkout. Province isn't
                // collected: this app only serves Surigao del Sur, so it's
                // a fixed constant (AddressFormatter::PROVINCE), never a
                // field a registrant could get wrong.
                'purok'       => 'required|string|max:255',
                'street'      => 'nullable|string|max:255',
                'barangay'    => 'required|string|max:255',
                'municipality' => 'required|in:' . implode(',', Seller::MUNICIPALITIES),
                'landmark'    => 'nullable|string|max:255',
            ]);

            $user = User::create([
                'name'             => $data['name'],
                'phone'            => $data['phone'],
                'email'            => $data['email'] ?? null,
                'password'         => $data['password'],
                'role'             => $data['role'],
                'avatar'           => $request->hasFile('avatar')
                                          ? $request->file('avatar')->store('avatars', config('filesystems.public_disk'))
                                          : null,
                'id_type'          => $data['id_type'],
                'id_number'        => $data['id_number'],
                // Private disk — a government ID scan must never be reachable by
                // a guessable public URL. Only served back via an admin-only route.
                'id_document_path'      => $request->file('id_document')->store('id-documents', config('filesystems.private_disk')),
                'id_document_back_path' => $request->file('id_document_back')->store('id-documents', config('filesystems.private_disk')),
                'selfie_path'           => $request->file('selfie')->store('selfies', config('filesystems.private_disk')),
                'purok'            => $data['purok'],
                'street'           => $data['street'] ?? null,
                'barangay'         => $data['barangay'],
                'municipality'     => $data['municipality'],
                'landmark'         => $data['landmark'] ?? null,
            ]);
            // Excluded from $fillable so a registrant can't set it themselves.
            $user->forceFill(['id_verification_status' => 'pending'])->save();

            if ($user->isSeller()) {
                Seller::create(['user_id' => $user->id]);
            }

            AuditService::log('auth.register', "New {$user->role} registered: {$user->name} (phone: {$user->phone})", $user);

            MailNotifier::send(
                $user->email,
                $user->isSeller() ? new SellerRegistrationReceived($user) : new BuyerRegistrationReceived($user)
            );

            Auth::login($user);
            $request->session()->regenerate();

            return $this->redirectByRole($user);
        } catch (ValidationException $e) {
            throw $e; // normal field errors — let framework redirect back with messages
        } catch (\Throwable $e) {
            Log::error('Register failed: ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'phone' => $request->input('phone'),
            ]);
            return redirect()->route('register')
                ->withInput()
                ->withErrors(['general' => 'Registration failed (' . class_basename($e) . '). Please try again.']);
        }
    }

    public function registerSellerPost(Request $request)
    {
        try {
            $data = $request->validate([
                'name'               => 'required|string|max:255',
                'phone'              => 'required|string|unique:users,phone',
                'email'              => 'nullable|email|unique:users,email',
                'password'           => ['required', 'string', 'confirmed', Password::default()],
                'business_name'      => 'required|string|max:255',
                'bio'                => 'required|string|max:1000',
                'latitude'           => 'required|numeric',
                'longitude'          => 'required|numeric',
                // No separate free-text "address" input anymore — it's
                // composed from these structured fields by Seller's saving()
                // hook, replacing what used to be one plain textbox next to
                // the map pin-drop.
                'purok'              => 'required|string|max:255',
                'street'             => 'nullable|string|max:255',
                'barangay'           => 'required|string|max:255',
                'municipality'       => 'required|in:' . implode(',', Seller::MUNICIPALITIES),
                'landmark'           => 'nullable|string|max:255',
                'avatar'             => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'dti_cert'           => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'sanitary_permit'    => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'barangay_clearance' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'id_type'            => 'required|in:' . implode(',', array_keys(User::ID_TYPES)),
                'id_number'          => 'required|string|max:50',
                'id_document'        => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'id_document_back'   => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'selfie'             => 'required|image|mimes:jpeg,png,jpg|max:5120',
            ]);

            $user = User::create([
                'name'             => $data['name'],
                'phone'            => $data['phone'],
                'email'            => $data['email'] ?? null,
                'password'         => $data['password'],
                'role'             => 'seller',
                'avatar'           => $request->hasFile('avatar')
                                          ? $request->file('avatar')->store('avatars', config('filesystems.public_disk'))
                                          : null,
                'id_type'          => $data['id_type'],
                'id_number'        => $data['id_number'],
                'id_document_path'      => $request->file('id_document')->store('id-documents', config('filesystems.private_disk')),
                'id_document_back_path' => $request->file('id_document_back')->store('id-documents', config('filesystems.private_disk')),
                'selfie_path'           => $request->file('selfie')->store('selfies', config('filesystems.private_disk')),
            ]);
            $user->forceFill(['id_verification_status' => 'pending'])->save();

            Seller::create([
                'user_id'                 => $user->id,
                'business_name'           => $data['business_name'] ?? null,
                'bio'                     => $data['bio'] ?? null,
                'latitude'                => $data['latitude'] ?? null,
                'longitude'               => $data['longitude'] ?? null,
                // No 'address' here — Seller's saving() hook composes it
                // from the structured fields below.
                'purok'                   => $data['purok'],
                'street'                  => $data['street'] ?? null,
                'barangay'                => $data['barangay'],
                'municipality'            => $data['municipality'],
                'landmark'                => $data['landmark'] ?? null,
                'dti_cert_path'           => $request->hasFile('dti_cert')
                                                ? $request->file('dti_cert')->store('sellers/docs', config('filesystems.public_disk'))
                                                : null,
                'sanitary_permit_path'    => $request->hasFile('sanitary_permit')
                                                ? $request->file('sanitary_permit')->store('sellers/docs', config('filesystems.public_disk'))
                                                : null,
                'barangay_clearance_path' => $request->hasFile('barangay_clearance')
                                                ? $request->file('barangay_clearance')->store('sellers/docs', config('filesystems.public_disk'))
                                                : null,
            ]);

            AuditService::log('auth.register', "New seller registered: {$user->name} (phone: {$user->phone})", $user);

            MailNotifier::send($user->email, new SellerRegistrationReceived($user));

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('seller.pending');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Seller register failed: ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'phone' => $request->input('phone'),
            ]);
            return redirect()->route('register.seller')
                ->withInput()
                ->withErrors(['general' => 'Registration failed (' . class_basename($e) . '). Please try again.']);
        }
    }

    public function otpSendPost(Request $request)
    {
        $request->validate(['phone' => 'required|string']);

        try {
            $result = $this->otp->send($request->phone);
            $devMode = empty(config('services.semaphore.key'));

            // A configured gateway that failed to deliver leaves the buyer
            // waiting on a code that will never arrive — tell them instead
            // of flashing a false "OTP sent". Dev mode is exempt: there's
            // no real gateway to fail, and the code is shown on screen.
            if (! $devMode && ! $result['delivered']) {
                return redirect()->route('login')
                    ->withErrors(['phone' => 'Could not send the OTP text right now. Please try again in a moment.']);
            }

            $flash = [
                'otp_sent'  => true,
                'otp_phone' => $request->phone,
            ];

            if ($devMode) {
                $flash['otp_dev_code'] = $result['code'];
            }

            return redirect()->route('login')->with($flash);
        } catch (\Throwable $e) {
            Log::error('OTP send failed: ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'phone' => $request->phone,
            ]);
            return redirect()->route('login')->withErrors(['phone' => 'Could not send OTP. Please try again.']);
        }
    }

    public function otpVerifyPost(Request $request)
    {
        $data = $request->validate([
            'phone' => 'required|string',
            'code'  => 'required|string|size:6',
        ]);

        try {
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
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('OTP verify failed: ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'phone' => $data['phone'] ?? null,
            ]);
            return redirect()->route('login')
                ->withErrors(['code' => 'Verification failed (' . class_basename($e) . '). Please try again.']);
        }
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

        if ($user->isRider()) {
            return redirect()->route('rider.dashboard');
        }

        return match ($user->role) {
            'admin'  => redirect()->route('admin.dashboard'),
            default  => redirect()->route('buyer.dashboard'),
        };
    }
}
