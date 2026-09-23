<?php

namespace App\Services;

use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Thin, safe wrapper around Mail::to()->queue() for the account-approval
 * notification emails: skips silently when there's no address on file
 * (seller registration doesn't even collect one — phone is the primary
 * identifier in this app), and never lets a mail failure break the
 * registration/approval/rejection action it's attached to — same
 * best-effort resilience posture as SmsService's sends.
 */
class MailNotifier
{
    public static function send(?string $to, Mailable $mailable): bool
    {
        if (! $to) {
            return false;
        }

        try {
            Mail::to($to)->queue($mailable);
            return true;
        } catch (\Throwable $e) {
            Log::error("Account notification email failed: {$e->getMessage()}");
            return false;
        }
    }
}
