<?php

namespace App\Services;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends time-sensitive code emails (admin 2FA, password reset) through the
 * one configured mailer — the environment's SMTP settings (MAIL_*). Returns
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
            $host   = config("mail.mailers.{$mailer}.host", 'n/a');
            Log::error("{$context} email via '{$mailer}' ({$host}) failed: {$e->getMessage()}");

            return false;
        }
    }
}
