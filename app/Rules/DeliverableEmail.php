<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An email we can actually deliver codes to (password reset, admin notices,
 * order updates): catches the common phone-keyboard typos of the big free
 * providers ("gmail.con", "gmial.com" …) with a "did you mean" suggestion,
 * and — outside the test suite — checks that the domain can receive mail
 * (MX record, or an A record as the RFC fallback).
 *
 * Use together with the normal 'email' rule, which checks the format.
 */
class DeliverableEmail implements ValidationRule
{
    /** Misspelled domain => the domain that was meant. */
    public const TYPOS = [
        'gmail.con' => 'gmail.com', 'gmail.co' => 'gmail.com', 'gmail.cm' => 'gmail.com', 'gmail.om' => 'gmail.com',
        'gmail.comm' => 'gmail.com', 'gmail.cpm' => 'gmail.com', 'gmail.xom' => 'gmail.com', 'gmail.vom' => 'gmail.com',
        'gmial.com' => 'gmail.com', 'gmai.com' => 'gmail.com', 'gamil.com' => 'gmail.com', 'gnail.com' => 'gmail.com',
        'gmaill.com' => 'gmail.com', 'gmal.com' => 'gmail.com', 'gmeil.com' => 'gmail.com', 'gmail.ph' => 'gmail.com',
        'yahoo.con' => 'yahoo.com', 'yaho.com' => 'yahoo.com', 'yahooo.com' => 'yahoo.com', 'yahoo.co' => 'yahoo.com',
        'yhoo.com' => 'yahoo.com', 'hotmail.con' => 'hotmail.com', 'hotmial.com' => 'hotmail.com', 'hotmai.com' => 'hotmail.com',
        'outlok.com' => 'outlook.com', 'outlook.con' => 'outlook.com', 'icloud.con' => 'icloud.com',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = trim((string) $value);
        $at = strrpos($value, '@');
        if ($at === false) {
            return; // the 'email' rule reports a malformed address
        }

        $domain = mb_strtolower(substr($value, $at + 1));

        if (isset(self::TYPOS[$domain])) {
            $fail(__('auth.email_typo', ['suggestion' => substr($value, 0, $at + 1) . self::TYPOS[$domain]]));

            return;
        }

        // DNS lookups are skipped in tests (no network, and example.com has no mail).
        if (! app()->runningUnitTests() && ! $this->domainReceivesMail($domain)) {
            $fail(__('auth.email_undeliverable'));
        }
    }

    private function domainReceivesMail(string $domain): bool
    {
        try {
            return checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A');
        } catch (\Throwable) {
            return true; // a DNS hiccup must never block a real registration
        }
    }
}
