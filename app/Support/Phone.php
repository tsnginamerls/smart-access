<?php

namespace App\Support;

/** Philippine mobile numbers, however they're typed. */
class Phone
{
    /** "+63 917-123 4567", "639171234567", "9171234567" → "09171234567" (anything else: just its digits). */
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '63')) {
            $digits = '0' . substr($digits, 2);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $digits = '0' . $digits;
        }

        return $digits;
    }
}
