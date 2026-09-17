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
use Illuminate\Support\Facades\Log;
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

        try {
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

    public function registerPost(Request $request)
    {
        try {
            $data = $request->validate([
                'name'        => 'required|string|max:255',
                'phone'       => 'required|string|unique:users,phone',
                'email'       => 'nullable|email|unique:users,email',
                'password'    => 'required|string|min:8|confirmed',
                'role'        => 'required|in:buyer,seller',
                'avatar'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'id_type'     => 'required|in:' . implode(',', array_keys(User::ID_TYPES)),
                'id_number'   => 'required|string|max:50',
                'id_document' => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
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
                'id_document_path' => $request->file('id_document')->store('id-documents', config('filesystems.private_disk')),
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

            AuditService::log('auth.register', "New buyer registered: {$user->name} (phone: {$user->phone})", $user);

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
                'password'           => 'required|string|min:8|confirmed',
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
            ]);

            $user = User::create([
                'name'             => $data['name'],
                'phone'            => $data['phone'],
                'password'         => $data['password'],
                'role'             => 'seller',
                'avatar'           => $request->hasFile('avatar')
                                          ? $request->file('avatar')->store('avatars', config('filesystems.public_disk'))
                                          : null,
                'id_type'          => $data['id_type'],
                'id_number'        => $data['id_number'],
                'id_document_path' => $request->file('id_document')->store('id-documents', config('filesystems.private_disk')),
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

    /**
     * Self-service rider application (additional to, not a replacement for,
     * the admin "Make Rider" shortcut on an existing account). Creates a
     * plain buyer-role account with is_rider left false — it only flips
     * true once an admin approves rider_application_status, so a pending
     * or rejected applicant never shows up as an assignable rider in the
     * meantime (see findBestAvailableRider() in SellerOrders, which only
     * ever queries is_rider = true).
     */
    public function registerRiderPost(Request $request)
    {
        try {
            $data = $request->validate([
                'name'            => 'required|string|max:255',
                'phone'           => 'required|string|unique:users,phone',
                'email'           => 'nullable|email|unique:users,email',
                'password'        => 'required|string|min:8|confirmed',
                'municipality'    => 'required|in:' . implode(',', Seller::MUNICIPALITIES),
                'vehicle_type'    => 'required|in:' . implode(',', User::VEHICLE_TYPES),
                'id_type'         => 'required|in:' . implode(',', array_keys(User::ID_TYPES)),
                'id_number'       => 'required|string|max:50',
                'id_document'     => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'drivers_license' => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'vehicle_or_cr'   => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
            ]);

            $user = User::create([
                'name'         => $data['name'],
                'phone'        => $data['phone'],
                'email'        => $data['email'] ?? null,
                'password'     => $data['password'],
                'role'         => 'buyer',
                'municipality' => $data['municipality'],
                'vehicle_type' => $data['vehicle_type'],
                'id_type'      => $data['id_type'],
                'id_number'    => $data['id_number'],
                // Private disk — same reasoning as the government ID:
                // never reachable by a guessable public URL, only served
                // back via an admin-only route.
                'id_document_path'      => $request->file('id_document')->store('id-documents', config('filesystems.private_disk')),
                'drivers_license_path'  => $request->file('drivers_license')->store('rider-documents', config('filesystems.private_disk')),
                'vehicle_or_cr_path'    => $request->file('vehicle_or_cr')->store('rider-documents', config('filesystems.private_disk')),
            ]);
            // Excluded from $fillable so an applicant can't set these themselves.
            $user->forceFill([
                'id_verification_status'   => 'pending',
                'rider_application_status' => 'pending_review',
            ])->save();

            AuditService::log('auth.register', "New rider applicant registered: {$user->name} (phone: {$user->phone})", $user);

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('rider.application-status');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Rider register failed: ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'phone' => $request->input('phone'),
            ]);
            return redirect()->route('register.rider')
                ->withInput()
                ->withErrors(['general' => 'Registration failed (' . class_basename($e) . '). Please try again.']);
        }
    }

    public function otpSendPost(Request $request)
    {
        $request->validate(['phone' => 'required|string']);

        try {
            $code = $this->otp->send($request->phone);

            $flash = [
                'otp_sent'  => true,
                'otp_phone' => $request->phone,
            ];

            // No SMS key → show code on screen (demo / staging mode)
            if (empty(config('services.semaphore.key'))) {
                $flash['otp_dev_code'] = $code;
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

        // rider_application_status is only ever set by the self-service
        // /register/rider flow — an account made a rider via the admin
        // "Make Rider" shortcut leaves it null forever, so this never
        // affects that existing path (it keeps landing on its normal
        // buyer/seller dashboard, same as before this feature existed).
        if (in_array($user->rider_application_status, ['pending_review', 'rejected'], true)) {
            return redirect()->route('rider.application-status');
        }
        if ($user->rider_application_status === 'active') {
            return redirect()->route('rider.dashboard');
        }

        return match ($user->role) {
            'admin'  => redirect()->route('admin.dashboard'),
            default  => redirect()->route('buyer.dashboard'),
        };
    }
}
