<?php

namespace App\Services;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends time-sensitive code emails (admin 2FA, password reset, the settings
 * test email) through the one configured mailer (MAIL_MAILER — Resend's HTTPS
 * API in production, since Render's free plan blocks outbound SMTP ports).
 *
 * Returns whether the send succeeded so callers can tell the user honestly,
 * logs every failure with the mailer and its exact error, and remembers the
 * last result (lastResult()) for System Health and the 2FA safety guard.
 */
class CodeMailer
{
    public const LAST_RESULT_KEY = 'mail:last_result';

    public static function send(string $to, Mailable $mailable, string $context): bool
    {
        $mailer = config('mail.default');

        try {
            Mail::to($to)->send($mailable);
            self::remember(true, $context, $mailer);

            return true;
        } catch (\Throwable $e) {
            $via = $mailer === 'smtp' ? 'smtp (' . config('mail.mailers.smtp.host') . ')' : $mailer;
            Log::error("{$context} email via {$via} failed: {$e->getMessage()}");
            self::remember(false, $context, $mailer, $e->getMessage());

            return false;
        }
    }

    /** @return array{ok: bool, at: string, context: string, mailer: string, error: ?string}|null */
    public static function lastResult(): ?array
    {
        return Cache::get(self::LAST_RESULT_KEY);
    }

    private static function remember(bool $ok, string $context, string $mailer, ?string $error = null): void
    {
        try {
            Cache::put(self::LAST_RESULT_KEY, [
                'ok'      => $ok,
                'at'      => now()->toIso8601String(),
                'context' => $context,
                'mailer'  => $mailer,
                'error'   => $error ? mb_substr($error, 0, 300) : null,
            ], now()->addDays(30));
        } catch (\Throwable) {
            // A cache outage must never break sending a code.
        }
    }
}
