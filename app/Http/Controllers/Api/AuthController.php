<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OtpCode;
use App\Models\Seller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'email'       => 'nullable|email|unique:users,email',
            'phone'       => 'required|string|unique:users,phone',
            'password'    => 'required|string|min:8|confirmed',
            'role'        => 'required|in:buyer,seller',
            'barangay_id' => 'nullable|exists:barangays,id',
        ]);

        $user = User::create([
            'name'        => $data['name'],
            'email'       => $data['email'] ?? null,
            'phone'       => $data['phone'],
            'password'    => $data['password'],
            'role'        => $data['role'],
            'barangay_id' => $data['barangay_id'] ?? null,
        ]);

        if ($user->isSeller()) {
            Seller::create(['user_id' => $user->id]);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user'  => $user->load('barangay', 'seller'),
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

        $user->tokens()->delete();
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user'  => $user->load('barangay', 'seller'),
            'token' => $token,
        ]);
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $data = $request->validate(['phone' => 'required|string']);
        $this->otp->send($data['phone']);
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
        return response()->json($request->user()->load('barangay', 'seller'));
    }
}
