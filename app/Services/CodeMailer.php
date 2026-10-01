<?php

namespace App\Services;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends time-sensitive code emails (admin 2FA, password reset) and tries a
 * second route before giving up:
 *
 *   1. the active mailer — which uses SMTP details saved in Admin → Settings
 *      when there are any (SystemConfigService), otherwise the environment;
 *   2. 'smtp_env' — the environment's SMTP settings, which Admin → Settings
 *      can never override. Skipped when it's the same server/login as #1.
 *
 * Without step 2, a wrong SMTP login saved in Admin → Settings would lock
 * every admin out for good: the 2FA code can't be sent, so nobody can log
 * in to fix the setting. Every failure is logged with the mailer, host and
 * the server's exact error so the cause is visible in the hosting logs.
 */
class CodeMailer
{
    public static function send(string $to, Mailable $mailable, string $context): bool
    {
        foreach (self::mailers() as $mailer) {
            try {
                Mail::mailer($mailer)->to($to)->send($mailable);

                return true;
            } catch (\Throwable $e) {
                $host = config("mail.mailers.{$mailer}.host", 'n/a');
                Log::error("{$context} email via '{$mailer}' ({$host}) failed: {$e->getMessage()}");
            }
        }

        return false;
    }

    /** @return array<int, string> */
    private static function mailers(): array
    {
        $default = config('mail.default');
        $mailers = [$default];

        $active = config("mail.mailers.{$default}", []);
        $env    = config('mail.mailers.smtp_env', []);

        $sameRoute = ($active['transport'] ?? null) === 'smtp'
            && ($active['host'] ?? null) === ($env['host'] ?? null)
            && ($active['username'] ?? null) === ($env['username'] ?? null)
            && ($active['password'] ?? null) === ($env['password'] ?? null);

        if ($default !== 'smtp_env' && ! empty($env['host']) && ! $sameRoute) {
            $mailers[] = 'smtp_env';
        }

        return $mailers;
    }
}
