<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OtpCode;
use App\Models\Seller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use App\Rules\DeliverableEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'email'       => ['required', 'string', 'max:255', 'email:rfc', new DeliverableEmail(), 'unique:users,email'],
            'phone'       => 'required|string|unique:users,phone',
            'password'    => ['required', 'string', 'confirmed', Password::default()],
            'role'        => 'required|in:buyer,seller',
            'id_type'          => 'required|in:' . implode(',', array_keys(User::ID_TYPES)),
            'id_number'        => 'required|string|max:50',
            'id_document'      => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'id_document_back' => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'selfie'           => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        // Same duplicate-account rules as the website (DuplicateAccountDetector).
        $duplicates = \App\Services\DuplicateAccountDetector::registrationErrors($data, $data['role'], $request->file('id_document'), $request->file('selfie'));
        if ($duplicates) {
            throw ValidationException::withMessages($duplicates);
        }

        $user = User::create([
            'name'             => $data['name'],
            'email'            => trim($data['email']),
            'phone'            => $data['phone'],
            'password'         => $data['password'],
            'role'             => $data['role'],
            'id_type'          => $data['id_type'],
            'id_number'        => $data['id_number'],
            'id_document_path'      => $request->file('id_document')->store('id-documents', config('filesystems.private_disk')),
            'id_document_back_path' => $request->file('id_document_back')->store('id-documents', config('filesystems.private_disk')),
            'selfie_path'           => $request->file('selfie')->store('selfies', config('filesystems.private_disk')),
        ]);
        // Excluded from $fillable so a registrant can't set it themselves.
        $user->forceFill(['id_verification_status' => 'pending'])->save();

        if ($user->isSeller()) {
            Seller::create(['user_id' => $user->id]);
        }

        \App\Services\DuplicateAccountDetector::recordRegistration($user, $request->file('id_document'), $request->file('selfie'));

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user'  => $user->load('seller'),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['login'])
            ->orWhere('phone', $data['login'])
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => ['Invalid credentials.'],
            ]);
        }

        \App\Services\AccountModeration::expireIfDue($user);
        if ($user->isBlocked()) {
            return response()->json(['message' => $user->blockedMessage(withReason: true)], 403);
        }

        $user->tokens()->delete();
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user'  => $user->load('seller'),
            'token' => $token,
        ]);
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $data = $request->validate(['phone' => 'required|string']);
        $result = $this->otp->send($data['phone']);
        $devMode = ! \App\Services\SmsService::isConfigured();

        if (! $devMode && ! $result['delivered']) {
            return response()->json(['message' => 'Could not send OTP. Please try again.'], 503);
        }

        return response()->json(['message' => 'OTP sent.']);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => 'required|string',
            'code'  => 'required|string|size:6',
        ]);

        if (! $this->otp->verify($data['phone'], $data['code'])) {
            return response()->json(['message' => 'Invalid or expired OTP.'], 422);
        }

        $user = User::where('phone', $data['phone'])->first();
        if ($user) {
            $user->update(['phone_verified_at' => now()]);
        }

        return response()->json(['message' => 'Phone verified.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user()->load('seller'));
    }
}
