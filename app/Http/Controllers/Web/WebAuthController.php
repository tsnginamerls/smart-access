<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Mail\BuyerRegistrationReceived;
use App\Mail\SellerRegistrationReceived;
use App\Models\Seller;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AccountModeration;
use App\Services\AdminTwoFactorService;
use App\Services\AuditService;
use App\Services\RiderSignInCode;
use App\Services\DuplicateAccountDetector;
use App\Services\LivenessEvidence;
use App\Services\LoginLockoutService;
use App\Services\MailNotifier;
use App\Services\OtpService;
use App\Rules\DeliverableEmail;
use App\Support\Locations;
use App\Support\RegistrationUploads;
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
                'login' => __('auth.login_locked', ['minutes' => $this->lockout->minutesRemaining($data['login'], $ip)]),
            ]);
        }

        try {
            $user = User::where('email', $data['login'])
                ->orWhere('phone', $data['login'])
                ->first();

            if (! $user || ! Hash::check($data['password'], $user->password)) {
                $this->lockout->recordFailure($data['login'], $ip);
                throw ValidationException::withMessages(['login' => __('auth.login_invalid')]);
            }

            $this->lockout->clear($data['login'], $ip);

            // Suspended/banned accounts can't sign in (account management);
            // a suspension that has run out is lifted here instead.
            AccountModeration::expireIfDue($user);
            if ($user->isBlocked()) {
                throw ValidationException::withMessages(['login' => $user->blockedMessage(withReason: true)]);
            }

            $settings = SiteSetting::current();

            // Maintenance mode: only admins may actually sign in while it's
            // on (MaintenanceModeMiddleware handles blocking everything
            // else for a non-admin who's already logged in).
            if ($settings->maintenance_mode && ! $user->isAdmin()) {
                throw ValidationException::withMessages([
                    'login' => __('auth.login_maintenance'),
                ]);
            }

            if ($settings->admin_2fa_enabled && $user->isAdmin()) {
                $request->session()->put('pending_2fa_user_id', $user->id);
                $request->session()->put('pending_2fa_remember', $request->boolean('remember'));

                return $this->redirectWithDeliveryResult($user, $this->twoFactor->sendCode($user));
            }

            // Riders: a one-time code emailed to their Gmail (RiderSignInCode).
            if ($user->isRider()) {
                if ($user->email) {
                    $request->session()->put('pending_rider_user_id', $user->id);
                    $request->session()->put('pending_rider_remember', $request->boolean('remember'));

                    return $this->redirectWithRiderCodeResult($user, app(RiderSignInCode::class)->send($user));
                }

                AuditService::log('auth.rider_no_email', "Rider signed in without an email code (no email on file): {$user->name}", $user);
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
                ->withErrors(['login' => __('auth.login_failed_generic', ['reason' => class_basename($e)])]);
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
            return redirect()->route('login')->withErrors(['code' => __('auth.twofa_session_expired')]);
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
            return back()->withErrors(['code' => __('auth.twofa_invalid_code')]);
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
            AdminTwoFactorService::CHANNEL_EMAIL => $redirect->with('status', __('auth.twofa_sent_email')),
            AdminTwoFactorService::CHANNEL_SMS   => $redirect->with('status', __('auth.twofa_sent_sms', [
                'phone' => AdminTwoFactorService::maskedPhone($user->phone) ?? __('auth.twofa_your_phone'),
            ])),
            default => $redirect->with('error', __('auth.twofa_send_failed')),
        };
    }

    // ── Rider sign-in code (emailed) ────────────────────────────────────

    public function riderCodeForm(Request $request)
    {
        $user = User::find($request->session()->get('pending_rider_user_id'));
        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.rider-code', ['maskedEmail' => RiderSignInCode::maskedEmail($user->email)]);
    }

    public function riderCodePost(Request $request)
    {
        $request->validate(['code' => 'required|string']);

        $user = User::find($request->session()->get('pending_rider_user_id'));
        if (! $user) {
            return redirect()->route('login')->withErrors(['login' => __('auth.twofa_session_expired')]);
        }

        $code = preg_replace('/\D/', '', (string) $request->input('code'));
        if (strlen($code) !== 6 || ! app(RiderSignInCode::class)->verify($user, $code)) {
            return back()->withErrors(['code' => __('auth.rider_code_invalid')]);
        }

        // Checked again: the account may have been suspended while the code was pending.
        AccountModeration::expireIfDue($user);
        if ($user->isBlocked() || ! $user->isRider()) {
            $request->session()->forget(['pending_rider_user_id', 'pending_rider_remember']);

            return redirect()->route('login')->withErrors(['login' => $user->isBlocked() ? $user->blockedMessage() : __('auth.login_invalid')]);
        }

        $remember = $request->session()->pull('pending_rider_remember', false);
        $request->session()->forget('pending_rider_user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();
        AuditService::log('auth.login', "Rider logged in with an emailed code: {$user->name}", $user);

        return $this->redirectByRole($user);
    }

    public function riderCodeResend(Request $request)
    {
        $user = User::find($request->session()->get('pending_rider_user_id'));
        if (! $user) {
            return redirect()->route('login');
        }

        return $this->redirectWithRiderCodeResult($user, app(RiderSignInCode::class)->send($user));
    }

    /** Says honestly whether the code went out. */
    private function redirectWithRiderCodeResult(User $user, bool $sent)
    {
        $redirect = redirect()->route('rider-code.form')->with('code_sent_at', now()->timestamp);

        return $sent
            ? $redirect->with('status', __('auth.rider_code_sent', ['email' => RiderSignInCode::maskedEmail($user->email)]))
            : $redirect->with('error', __('auth.rider_code_send_failed'));
    }

    public function registerPost(Request $request)
    {
        $this->normalizeRegistrationPhone($request);
        try {
            $data = $request->validate([
                'name'        => 'required|string|max:255',
                'name_is_different' => 'nullable|boolean',
                'phone'       => ['required', 'string', 'regex:/^09\d{9}$/', 'unique:users,phone'],
                // Required and checked: codes and order updates are emailed.
                'email'       => ['required', 'string', 'max:255', 'email:rfc', new DeliverableEmail(), 'unique:users,email'],
                'password'    => ['required', 'string', 'confirmed', Password::default()],
                'role'        => 'required|in:buyer,seller',
                'avatar'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
                'id_type'          => 'required|in:' . implode(',', array_keys(User::ID_TYPES)),
                'id_number'        => 'required|string|max:50',
                // A photo, not a PDF: the ID details check reads it.
                'id_document'      => 'required|file|mimes:jpeg,png,jpg|max:5120',
                // The selfie comes only from the live face scan (face-scan.js).
                'liveness_status'  => 'required|in:passed',
                'id_ocr_status'    => 'nullable|in:match,mismatch,unreadable,unchecked',
                'id_name_status'   => 'nullable|in:match,mismatch,unreadable,unchecked',
                'id_document_back' => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'selfie'           => 'required|image|mimes:jpeg,png,jpg|max:5120',
                // One photo per random step + the scan summary + privacy consent.
                ...LivenessEvidence::rules(),
                // Delivery address — every account gets a saved default,
                // reusable (and editable) at checkout. Province isn't
                // collected: this app only serves Surigao del Sur, so it's
                // a fixed constant (AddressFormatter::PROVINCE), never a
                // field a registrant could get wrong.
                'purok'       => 'required|string|max:255',
                'street'      => 'nullable|string|max:255',
                // From the Province → Municipality → Barangay picker: the
                // barangay must belong to the chosen town (config/locations.php).
                'barangay'    => ['required', 'string', Locations::barangayRule($request->input('municipality'))],
                'municipality' => 'required|in:' . implode(',', Seller::MUNICIPALITIES),
                'landmark'    => 'nullable|string|max:255',
                // Optional map pin — pre-fills checkout, gives riders an exact spot.
                ...Locations::coordinateRules(),
                // A seller signing up through this form accepts the Seller Terms too.
                'accept_terms' => 'accepted_if:role,seller',
            ], [
                'barangay.in' => __('location.barangay_invalid', ['municipality' => $request->input('municipality')]),
                'accept_terms.accepted_if' => __('terms.register_required'),
                'id_document.mimes' => __('identity.id_front_image'),
                'phone.regex' => __('auth.phone_invalid'),
                // Same words as the live check while typing (registerCheck).
                'phone.unique' => __('identity.duplicate_phone'),
                'email.unique' => __('identity.duplicate_email'),
                'liveness_status.required' => __('identity.scan_required'),
                'liveness_status.in' => __('identity.scan_required'),
                ...LivenessEvidence::messages(),
            ]);

            $this->guardAgainstDuplicates($request, $data, $data['role']);

            $user = User::create([
                'name'             => $data['name'],
                'phone'            => $data['phone'],
                'email'            => trim($data['email']),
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
            // id_verification_status is excluded from $fillable so a registrant
            // can't set it themselves; latitude/longitude are set explicitly
            // here (they're also a rider's live position, never mass-assigned).
            $user->forceFill([
                'id_verification_status' => 'pending',
                'latitude'  => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'terms_accepted_at' => $user->isSeller() ? now() : null,
                'terms_version' => $user->isSeller() ? \App\Services\SellerTerms::version() : null,
            ])->save();

            if ($user->isSeller()) {
                Seller::create(['user_id' => $user->id]);
            }

            // Identity fingerprints + face check result, then duplicate flags.
            DuplicateAccountDetector::recordRegistration($user, $request->file('id_document'), $request->file('selfie'), [
                'status' => $request->input('face_match_status'),
                'score' => $request->input('face_match_score'),
                'descriptor' => $request->input('face_descriptor'),
                'liveness' => $request->input('liveness_status'),
                'id_ocr' => $request->input('id_ocr_status'),
                'id_name' => $request->input('id_name_status'),
            ]);
            LivenessEvidence::store($user, $request->file('liveness_frames', []), $request->input('liveness_result'));

            AuditService::log('auth.register', "New {$user->role} registered: {$user->name} (phone: {$user->phone})", $user);

            MailNotifier::send(
                $user->email,
                $user->isSeller() ? new SellerRegistrationReceived($user) : new BuyerRegistrationReceived($user)
            );

            RegistrationUploads::forget($request, 'buyer');
            Auth::login($user);
            $request->session()->regenerate();

            return $this->registrationResponse($request, $this->redirectByRole($user)
                ->with('status', __($user->isSeller() ? 'auth.registered_welcome_seller' : 'auth.registered_welcome')));
        } catch (ValidationException $e) {
            // Normal field errors — keep the photos that arrived so they don't
            // have to be chosen (and the face scan redone) again.
            RegistrationUploads::stash($request, 'buyer');
            return $this->registrationFailed($request, $e, 'register');
        } catch (\Throwable $e) {
            RegistrationUploads::stash($request, 'buyer');
            Log::error('Register failed: ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'phone' => $request->input('phone'),
            ]);
            return $this->registrationResponse($request, redirect()->route('register')
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['general' => __('auth.register_failed', ['reason' => class_basename($e)])]), 500);
        }
    }

    public function registerSellerPost(Request $request)
    {
        $this->normalizeRegistrationPhone($request);
        try {
            $data = $request->validate([
                'name'               => 'required|string|max:255',
                'name_is_different'  => 'nullable|boolean',
                'phone'              => ['required', 'string', 'regex:/^09\d{9}$/', 'unique:users,phone'],
                'email'              => ['required', 'string', 'max:255', 'email:rfc', new DeliverableEmail(), 'unique:users,email'],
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
                'barangay'           => ['required', 'string', Locations::barangayRule($request->input('municipality'))],
                'municipality'       => 'required|in:' . implode(',', Seller::MUNICIPALITIES),
                'landmark'           => 'nullable|string|max:255',
                'avatar'             => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
                // Accreditation documents are required (IT-expert feedback):
                // the admin approves a stall only with all three on file.
                'dti_cert'           => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'sanitary_permit'    => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'barangay_clearance' => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'id_type'            => 'required|in:' . implode(',', array_keys(User::ID_TYPES)),
                'id_number'          => 'required|string|max:50',
                // A photo, not a PDF: the ID details check reads it.
                'id_document'        => 'required|file|mimes:jpeg,png,jpg|max:5120',
                // The selfie comes only from the live face scan (face-scan.js).
                'liveness_status'    => 'required|in:passed',
                'id_ocr_status'      => 'nullable|in:match,mismatch,unreadable,unchecked',
                'id_name_status'     => 'nullable|in:match,mismatch,unreadable,unchecked',
                'id_document_back'   => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'selfie'             => 'required|image|mimes:jpeg,png,jpg|max:5120',
                ...LivenessEvidence::rules(),
                // Seller Terms and Conditions (panel revision).
                'accept_terms'       => 'accepted',
            ], [
                'barangay.in' => __('location.barangay_invalid', ['municipality' => $request->input('municipality')]),
                'accept_terms.accepted' => __('terms.register_required'),
                'id_document.mimes' => __('identity.id_front_image'),
                'phone.regex' => __('auth.phone_invalid'),
                // Same words as the live check while typing (registerCheck).
                'phone.unique' => __('identity.duplicate_phone'),
                'email.unique' => __('identity.duplicate_email'),
                'liveness_status.required' => __('identity.scan_required'),
                'liveness_status.in' => __('identity.scan_required'),
                ...LivenessEvidence::messages(),
            ]);

            $this->guardAgainstDuplicates($request, $data, 'seller');

            $user = User::create([
                'name'             => $data['name'],
                'phone'            => $data['phone'],
                'email'            => trim($data['email']),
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
            $user->forceFill([
                'id_verification_status' => 'pending',
                'terms_accepted_at' => now(),
                'terms_version' => \App\Services\SellerTerms::version(),
            ])->save();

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

            // Identity fingerprints + face check result, then duplicate flags.
            DuplicateAccountDetector::recordRegistration($user, $request->file('id_document'), $request->file('selfie'), [
                'status' => $request->input('face_match_status'),
                'score' => $request->input('face_match_score'),
                'descriptor' => $request->input('face_descriptor'),
                'liveness' => $request->input('liveness_status'),
                'id_ocr' => $request->input('id_ocr_status'),
                'id_name' => $request->input('id_name_status'),
            ]);
            LivenessEvidence::store($user, $request->file('liveness_frames', []), $request->input('liveness_result'));

            AuditService::log('auth.register', "New seller registered: {$user->name} (phone: {$user->phone})", $user);

            MailNotifier::send($user->email, new SellerRegistrationReceived($user));

            RegistrationUploads::forget($request, 'seller');
            Auth::login($user);
            $request->session()->regenerate();

            return $this->registrationResponse($request, redirect()->route('seller.pending')
                ->with('status', __('auth.registered_welcome_seller')));
        } catch (ValidationException $e) {
            RegistrationUploads::stash($request, 'seller');
            return $this->registrationFailed($request, $e, 'register.seller');
        } catch (\Throwable $e) {
            RegistrationUploads::stash($request, 'seller');
            Log::error('Seller register failed: ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'phone' => $request->input('phone'),
            ]);
            return $this->registrationResponse($request, redirect()->route('register.seller')
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['general' => __('auth.register_failed', ['reason' => class_basename($e)])]), 500);
        }
    }

    /**
     * Duplicate accounts and the identity checks (panel revision): stops a
     * second account for the same role (same phone, inbox, ID number, ID
     * photo or selfie — DuplicateAccountDetector), asks for the "it's really
     * me" box when the selfie didn't match the ID, and refuses an ID number
     * that doesn't match the number read from the ID photo (or an unreadable
     * photo without the manual-review box).
     */
    /**
     * The registration form is sent by registration-submit.js (progress
     * screen, header X-Registration-Submit) — it gets JSON {redirect} and
     * opens that page itself; a plain form post (no JavaScript) still gets
     * the redirect. Errors and typed values are flashed either way, so the
     * form page shows them.
     */
    private function registrationResponse(Request $request, \Illuminate\Http\RedirectResponse $redirect, int $status = 200)
    {
        if ($request->header('X-Registration-Submit') !== '1') {
            return $redirect;
        }

        return response()->json(['ok' => $status < 400, 'redirect' => $redirect->getTargetUrl()], $status);
    }

    private function registrationFailed(Request $request, ValidationException $e, string $route)
    {
        // Every detail another account already uses is reported in one go —
        // even when some other field (e.g. the password) failed first, so the
        // person doesn't fix one thing only to be told about the next.
        $taken = $this->takenDetails($request, $route === 'register.seller' ? 'seller' : ($request->input('role') === 'seller' ? 'seller' : 'buyer'));
        $errors = $e->errors();
        foreach ($taken as $item) {
            $errors[$item['field']] = [$item['message']];
        }

        $redirect = redirect()->route($route)
            ->withInput($request->except(['password', 'password_confirmation']))
            ->withErrors($errors)
            ->with('registration_taken', $taken);

        if ($request->header('X-Registration-Submit') !== '1') {
            return $redirect;
        }

        return response()->json([
            'ok' => false,
            'redirect' => $redirect->getTargetUrl(),
            'errors' => count($errors),
            // Shown on the progress screen: label + what was typed.
            'taken' => array_map(fn ($t) => ['label' => $t['label'], 'value' => $t['value']], $taken),
        ], 422);
    }

    /**
     * The details from this registration that another account already uses
     * (DuplicateAccountDetector — phone in any format, email inbox, exact
     * full name unless "different person" was ticked, ID number of the same
     * role), each with a label, the value as typed and the message.
     *
     * @return list<array{field: string, label: string, value: string, message: string}>
     */
    private function takenDetails(Request $request, string $role): array
    {
        $data = array_filter([
            'name' => trim((string) $request->input('name')),
            'phone' => \App\Support\Phone::normalize((string) $request->input('phone')),
            'email' => trim((string) $request->input('email')),
            'id_number' => trim((string) $request->input('id_number')),
        ], fn ($v) => $v !== '');
        $data['name_is_different'] = $request->boolean('name_is_different');

        $found = DuplicateAccountDetector::registrationErrors($data, $role);
        $taken = [];
        foreach (['name', 'phone', 'email', 'id_number'] as $field) {
            if (isset($found[$field])) {
                $taken[] = [
                    'field' => $field,
                    'label' => __('auth.taken_' . $field),
                    'value' => trim((string) $request->input($field)),
                    'message' => $found[$field],
                ];
            }
        }

        return $taken;
    }

    /**
     * Live check while someone fills in the registration form (registration-
     * checks.js): is this mobile number / email / ID number usable? The same
     * rules the final submit applies (format, DeliverableEmail's typo hint,
     * DuplicateAccountDetector — phone and email across all accounts, the ID
     * number within the same role), so the warning appears before they've
     * uploaded anything. Throttled (register-check); the answer only says
     * "already registered", never whose account it is.
     */
    public function registerCheck(Request $request)
    {
        $data = $request->validate([
            'field' => 'required|in:phone,email,id_number,name',
            'value' => 'nullable|string|max:255',
            'role' => 'required|in:buyer,seller',
        ]);
        $value = trim((string) ($data['value'] ?? ''));
        if ($value === '') {
            return response()->json(['ok' => true, 'message' => null]);
        }

        $message = null;
        if ($data['field'] === 'phone') {
            $value = \App\Support\Phone::normalize($value);
            if (! preg_match('/^09\d{9}$/', $value)) {
                $message = __('auth.phone_invalid');
            }
        } elseif ($data['field'] === 'email') {
            $validator = \Illuminate\Support\Facades\Validator::make(['email' => $value], ['email' => ['email:rfc', new DeliverableEmail()]]);
            $message = $validator->fails() ? $validator->errors()->first('email') : null;
        }

        $message ??= DuplicateAccountDetector::registrationErrors([$data['field'] => $value], $data['role'])[$data['field']] ?? null;

        return response()->json(['ok' => $message === null, 'message' => $message]);
    }

    /** "+63 917-123 4567", "639171234567", "9171234567" → "09171234567" before it's checked. */
    private function normalizeRegistrationPhone(Request $request): void
    {
        if (is_string($request->input('phone')) && trim($request->input('phone')) !== '') {
            $request->merge(['phone' => \App\Support\Phone::normalize($request->input('phone'))]);
        }
    }

    private function guardAgainstDuplicates(Request $request, array $data, string $role): void
    {
        $errors = DuplicateAccountDetector::registrationErrors($data, $role, $request->file('id_document'), $request->file('selfie'));

        if ($request->input('face_match_status') === 'mismatch' && ! $request->boolean('face_override')) {
            $errors['face_override'] = __('identity.face_override_required');
        }

        // ID details check (id-check.js): the typed number must be the one on the ID.
        if ($request->input('id_ocr_status') === 'mismatch') {
            $errors['id_number'] = __('identity.idc_error_mismatch');
        } elseif ($request->input('id_ocr_status') === 'unreadable' && ! $request->boolean('id_ocr_override')) {
            $errors['id_ocr_status'] = __('identity.idc_error_unreadable');
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * OTP sign-in, step 1: text a 6-digit code to the account's phone.
     *
     * The number is matched however it's typed (User::findByPhone()), and no
     * code is sent to a number with no account. The pending sign-in is kept
     * in the session (`otp_login`, 10 minutes — the code's own lifetime), not
     * flashed, so a mistyped code shows an error on the code screen instead
     * of throwing the buyer back to the start.
     */
    public function otpSendPost(Request $request)
    {
        $request->validate(['phone' => 'required|string']);

        $user = User::findByPhone($request->phone);
        if (! $user) {
            return redirect()->route('login')->withInput()->with('otp_tab', true)
                ->withErrors(['phone' => __('auth.otp_no_account')]);
        }

        AccountModeration::expireIfDue($user);
        if ($user->isBlocked()) {
            return redirect()->route('login')->withInput()->with('otp_tab', true)
                ->withErrors(['phone' => $user->blockedMessage()]);
        }

        // Riders sign in with their password and a code sent to their email.
        if ($user->isRider()) {
            return redirect()->route('login')->withInput()->with('otp_tab', true)
                ->withErrors(['phone' => __('auth.otp_rider_use_email')]);
        }

        try {
            $result = $this->otp->send($user->phone);
            // Dev mode shows the code on screen, so it must never happen in
            // production: there, a missing SMS gateway key would let anyone
            // who knows a phone number sign in as that account. Same rule as
            // PasswordResetController.
            $devMode = ! \App\Services\SmsService::isConfigured() && ! app()->isProduction();

            // A configured gateway that failed to deliver (or, in production,
            // no gateway at all) leaves the buyer waiting on a code that will
            // never arrive — tell them instead of flashing a false "OTP sent".
            if (! $devMode && ! $result['delivered']) {
                return redirect()->route('login')->withInput()->with('otp_tab', true)
                    ->withErrors(['phone' => __('auth.otp_gateway_failed')]);
            }

            $request->session()->put('otp_login', [
                'phone'      => $user->phone,
                'expires_at' => now()->addMinutes(10)->timestamp,
            ]);

            return redirect()->route('login')->with($devMode ? ['otp_dev_code' => $result['code']] : []);
        } catch (\Throwable $e) {
            Log::error('OTP send failed: ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'phone' => $request->phone,
            ]);

            return redirect()->route('login')->withInput()->with('otp_tab', true)
                ->withErrors(['phone' => __('auth.otp_send_failed')]);
        }
    }

    /**
     * OTP sign-in, step 2: the correct code signs the account straight in
     * (the code box submits itself on the 6th digit). Same rules as a
     * password sign-in: maintenance mode only lets admins in, and an admin
     * with 2FA enabled still has to pass 2FA.
     */
    public function otpVerifyPost(Request $request)
    {
        $pending = $request->session()->get('otp_login');

        if (! $pending || $pending['expires_at'] < now()->timestamp) {
            $request->session()->forget('otp_login');

            return redirect()->route('login')->with('otp_tab', true)
                ->withErrors(['code' => __('auth.otp_restart')]);
        }

        $code = preg_replace('/\D/', '', (string) $request->input('code'));

        try {
            if (strlen($code) !== 6 || ! $this->otp->verify($pending['phone'], $code)) {
                return redirect()->route('login')->withErrors(['code' => __('auth.otp_invalid')]);
            }

            $request->session()->forget('otp_login');
            $user = User::findByPhone($pending['phone']);

            if (! $user) {
                return redirect()->route('login')->with('otp_tab', true)
                    ->withErrors(['phone' => __('auth.otp_no_account')]);
            }

            if ($user->isBlocked()) {
                return redirect()->route('login')->withErrors(['login' => $user->blockedMessage(withReason: true)]);
            }

            if ($user->isRider()) {
                return redirect()->route('login')->withErrors(['login' => __('auth.otp_rider_use_email')]);
            }

            $user->update(['phone_verified_at' => now()]);
            $settings = SiteSetting::current();

            if ($settings->maintenance_mode && ! $user->isAdmin()) {
                return redirect()->route('login')->withErrors(['login' => __('auth.login_maintenance')]);
            }

            if ($settings->admin_2fa_enabled && $user->isAdmin()) {
                $request->session()->put('pending_2fa_user_id', $user->id);
                $request->session()->put('pending_2fa_remember', false);

                return $this->redirectWithDeliveryResult($user, $this->twoFactor->sendCode($user));
            }

            Auth::login($user);
            $request->session()->regenerate();
            AuditService::log('auth.login_otp', "User logged in with an SMS code: {$user->name} ({$user->role})", $user);

            return $this->redirectByRole($user);
        } catch (\Throwable $e) {
            Log::error('OTP verify failed: ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'phone' => $pending['phone'] ?? null,
            ]);

            return redirect()->route('login')
                ->withErrors(['code' => __('auth.otp_verify_failed', ['reason' => class_basename($e)])]);
        }
    }

    /** "Use a different number" on the code screen. */
    public function otpCancel(Request $request)
    {
        $request->session()->forget('otp_login');

        return redirect()->route('login')->with('otp_tab', true);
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
