<?php

namespace App\Services;

use App\Mail\UserNotificationMail;
use App\Models\AdminTwoFactorCode;
use App\Models\User;

/**
 * Rider sign-in, step 2 (as described in the capstone paper): after the
 * password, a 6-digit one-time code is emailed to the rider's own inbox
 * (Gmail) and must be entered before the rider dashboard opens.
 *
 * Email only — never SMS. The codes live in the same short-lived table as
 * the admin 2FA codes (admin_two_factor_codes, keyed by user_id), valid for
 * CODE_TTL_MINUTES, single use; sending a new code voids the old ones.
 * A rider with no email on file can't receive one: WebAuthController lets
 * them in with the password alone and audit-logs it, and Admin → Riders
 * asks the admin to add the email (rider accounts now require one).
 */
class RiderSignInCode
{
    public const CODE_TTL_MINUTES = 10;

    /** Emails a fresh code. False when the email couldn't be sent. */
    public function send(User $rider): bool
    {
        if (! $rider->email) {
            return false;
        }

        AdminTwoFactorCode::where('user_id', $rider->id)->whereNull('used_at')->delete();

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        AdminTwoFactorCode::create([
            'user_id' => $rider->id,
            'code' => $code,
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
        ]);

        $locale = $rider->notificationLocale();
        $t = fn (string $key, array $replace = []) => __("auth.{$key}", $replace, $locale);

        return CodeMailer::send($rider->email, new UserNotificationMail(
            subjectLine: $t('rider_code_mail_subject'),
            paragraphs: [
                $t('rider_code_mail_line', ['minutes' => self::CODE_TTL_MINUTES]),
                $t('rider_code_mail_warning'),
            ],
            details: [],
            code: $code,
            codeLabel: $t('rider_code_mail_label'),
            ctaUrl: null,
            ctaText: null,
        ), 'Rider sign-in code');
    }

    public function verify(User $rider, string $code): bool
    {
        $record = AdminTwoFactorCode::where('user_id', $rider->id)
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

    /** "m•••@gmail.com" — tells the rider which inbox to check. */
    public static function maskedEmail(?string $email): ?string
    {
        if (! $email || ! str_contains($email, '@')) {
            return null;
        }
        [$name, $domain] = explode('@', $email, 2);

        return mb_substr($name, 0, 1) . str_repeat('•', max(2, min(6, mb_strlen($name) - 1))) . '@' . $domain;
    }
}
