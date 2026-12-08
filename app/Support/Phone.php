<?php

namespace App\Support;

class Phone
{
    /** Dialling codes offered on the forms. */
    public const CODES = [
        '+1' => 'United States / Canada (+1)',
        '+61' => 'Australia (+61)',
        '+1340' => 'US Virgin Islands (+1 340)',
        '+44' => 'United Kingdom (+44)',
        '+353' => 'Ireland (+353)',
    ];

    /** E.164 form, or null when the number cannot be one. A number typed with + keeps its own code. */
    public static function e164(?string $code, ?string $number): ?string
    {
        $number = trim((string) $number);
        if ($number === '' || preg_match('/[^\d\s().+\-]/', $number)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $number);
        if (! str_starts_with($number, '+')) {
            $prefix = preg_replace('/\D/', '', (string) $code);
            if ($prefix === '') {
                return null;
            }
            if ($prefix === '1340') {
                $digits = strlen($digits) === 7 ? $digits : substr($digits, -7);
            } elseif ($prefix === '1' && strlen($digits) === 11 && $digits[0] === '1') {
                $digits = substr($digits, 1);
            } else {
                $digits = ltrim($digits, '0');
            }
            if (strlen($digits) < 6) {
                return null;
            }
            $digits = $prefix.$digits;
        }

        return preg_match('/^[1-9]\d{7,14}$/', $digits) ? '+'.$digits : null;
    }
}
