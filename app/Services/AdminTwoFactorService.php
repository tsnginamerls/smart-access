<?php

namespace App\Services;

use App\Mail\AdminTwoFactorCodeMail;
use App\Models\AdminMfaBackupCode;
use App\Models\AdminTwoFactorCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 2FA for admin accounts only (SiteSetting::admin_2fa_enabled). The code goes
 * by email first and falls back to SMS (Semaphore) when the email can't be
 * sent and the admin has a phone number. Separate from OtpService, which is
 * the buyer/seller SMS login OTP.
 */
class AdminTwoFactorService
{
    private const CODE_TTL_MINUTES = 10;

    public const CHANNEL_EMAIL = 'email';
    public const CHANNEL_SMS = 'sms';

    /**
     * Issues a fresh code (invalidating older ones) and delivers it.
     *
     * @param  bool  $smsOnly  skip email and go straight to SMS ("Send by SMS instead")
     * @return string|null the channel that delivered it (CHANNEL_EMAIL /
     *         CHANNEL_SMS), or null when nothing could be sent — callers
     *         must tell the admin honestly instead of pretending it went out.
     */
    public function sendCode(User $user, bool $smsOnly = false): ?string
    {
        AdminTwoFactorCode::where('user_id', $user->id)->whereNull('used_at')->delete();

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        AdminTwoFactorCode::create([
            'user_id'    => $user->id,
            'code'       => $code,
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
        ]);

        if (! $smsOnly) {
            $to = self::deliveryAddress($user);

            if ($to && CodeMailer::send($to, new AdminTwoFactorCodeMail($code, self::CODE_TTL_MINUTES), 'Admin 2FA')) {
                return self::CHANNEL_EMAIL;
            }
        }

        if ($user->phone && app(SmsService::class)->send(
            $user->phone,
            "Your Smart Market admin login code is {$code}. It expires in " . self::CODE_TTL_MINUTES . ' minutes. Never share this code.'
        )) {
            AuditService::log(
                'auth.2fa_sms_fallback',
                $smsOnly
                    ? "Admin 2FA code sent by SMS on request: {$user->name}"
                    : "Admin 2FA email failed; code sent by SMS instead: {$user->name}",
                $user
            );

            return self::CHANNEL_SMS;
        }

        return null;
    }

    /** "•••• 1234" — enough for the admin to recognise their number, never the whole thing. */
    public static function maskedPhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return strlen($digits) >= 4 ? '•••• ' . substr($digits, -4) : null;
    }

    /**
     * ADMIN_2FA_EMAIL (config services.admin_2fa.email) wins over the admin
     * account's own address, which for the seeded admin isn't a real inbox.
     * Quotes or spaces pasted into the hosting dashboard along with it are
     * stripped (a stray `"` once made every code email fail); a value that
     * still isn't an email address is logged and ignored.
     */
    public static function deliveryAddress(User $user): ?string
    {
        $override = trim((string) config('services.admin_2fa.email'), " \t\n\r\0\x0B\"'");

        if ($override !== '' && ! filter_var($override, FILTER_VALIDATE_EMAIL)) {
            Log::warning("ADMIN_2FA_EMAIL is not a valid email address ({$override}); using the admin account's own email.");
            $override = '';
        }

        return $override ?: $user->email;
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
    public static function hasRecoveryCode(): bool
    {
        return strlen((string) config('services.admin_2fa.recovery_code')) >= 12;
    }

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
