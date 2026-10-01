<?php

namespace App\Services;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends time-sensitive code emails (admin 2FA, password reset) through the
 * one configured mailer (MAIL_MAILER — Resend's HTTPS API in production,
 * since Render's free plan blocks outbound SMTP ports). Returns
 * whether the send succeeded so callers can tell the user honestly, and logs
 * every failure with the SMTP server and its exact error so the cause shows
 * up in the hosting logs and Admin → Error Logs.
 */
class CodeMailer
{
    public static function send(string $to, Mailable $mailable, string $context): bool
    {
        try {
            Mail::to($to)->send($mailable);

            return true;
        } catch (\Throwable $e) {
            $mailer = config('mail.default');
            $via    = $mailer === 'smtp' ? 'smtp (' . config('mail.mailers.smtp.host') . ')' : $mailer;
            Log::error("{$context} email via {$via} failed: {$e->getMessage()}");

            return false;
        }
    }
}
