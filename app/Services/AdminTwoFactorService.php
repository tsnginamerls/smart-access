<?php

namespace App\Services;

use App\Mail\AdminTwoFactorCodeMail;
use App\Models\AdminMfaBackupCode;
use App\Models\AdminTwoFactorCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Email-delivered 2FA for admin accounts only (SiteSetting::admin_2fa_enabled).
 * Separate from OtpService, which is the buyer/seller SMS login OTP —
 * different channel (email vs SMS), different audience (admin only).
 */
class AdminTwoFactorService
{
    private const CODE_TTL_MINUTES = 10;

    /**
     * @return bool whether the email actually sent (mirrors OtpService::send's
     *         'delivered' flag — callers should tell the admin if this fails
     *         rather than pretending the code went out).
     */
    public function sendCode(User $user): bool
    {
        AdminTwoFactorCode::where('user_id', $user->id)->whereNull('used_at')->delete();

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        AdminTwoFactorCode::create([
            'user_id'    => $user->id,
            'code'       => $code,
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
        ]);

        $to = self::deliveryAddress($user);

        if (! $to) {
            return false;
        }

        return CodeMailer::send($to, new AdminTwoFactorCodeMail($code, self::CODE_TTL_MINUTES), 'Admin 2FA');
    }

    /**
     * ADMIN_2FA_EMAIL (config services.admin_2fa.email) wins over the admin
     * account's own address, which for the seeded admin isn't a real inbox.
     */
    public static function deliveryAddress(User $user): ?string
    {
        return config('services.admin_2fa.email') ?: $user->email;
    }

    public function verifyCode(User $user, string $code): bool
    {
        $record = AdminTwoFactorCode::where('user_id', $user->id)
            ->where('code', $code)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $record) {
            return false;
        }

        $record->update(['used_at' => now()]);
        return true;
    }

    /**
     * ADMIN_RECOVERY_CODE (config services.admin_2fa.recovery_code) — an
     * emergency code set only in the hosting dashboard, so an email outage
     * can never permanently lock every admin out. Ignored unless it's at
     * least 12 characters long; compared in constant time.
     */
    public function verifyRecoveryCode(string $code): bool
    {
        $recovery = (string) config('services.admin_2fa.recovery_code');

        return strlen($recovery) >= 12 && hash_equals($recovery, trim($code));
    }

    public function verifyBackupCode(User $user, string $code): bool
    {
        $code = strtoupper(trim($code));

        $candidates = AdminMfaBackupCode::where('user_id', $user->id)->whereNull('used_at')->get();

        foreach ($candidates as $candidate) {
            if (Hash::check($code, $candidate->code_hash)) {
                $candidate->update(['used_at' => now()]);
                return true;
            }
        }

        return false;
    }

    public function remainingBackupCodes(User $user): int
    {
        return AdminMfaBackupCode::where('user_id', $user->id)->whereNull('used_at')->count();
    }

    /**
     * Generates a fresh set of 10 backup codes, invalidating any previous
     * ones. Returns the PLAIN codes — this is the only moment they're ever
     * visible; only their hashes are stored.
     *
     * @return array<int, string>
     */
    public function regenerateBackupCodes(User $user): array
    {
        AdminMfaBackupCode::where('user_id', $user->id)->delete();

        $plainCodes = [];

        for ($i = 0; $i < 10; $i++) {
            $plain = strtoupper(Str::random(4) . '-' . Str::random(4));
            $plainCodes[] = $plain;

            AdminMfaBackupCode::create([
                'user_id'   => $user->id,
                'code_hash' => Hash::make($plain),
            ]);
        }

        return $plainCodes;
    }
}
