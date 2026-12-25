<?php

namespace App\Support;

class Phone
{
    public static function normalise(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $trimmed = trim($input);

        if ($trimmed === '') {
            return null;
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if ($digits === '') {
            return null;
        }

        if ($hasPlus) {
            if (strlen($digits) < 8 || strlen($digits) > 15) {
                return null;
            }

            return '+'.$digits;
        }

        if (str_starts_with($digits, '211')) {
            $digits = substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $digits = ltrim($digits, '0');
        }

        if (strlen($digits) !== 9) {
            return null;
        }

        return '+211'.$digits;
    }
}
