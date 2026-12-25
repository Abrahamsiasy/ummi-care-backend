<?php

namespace App\Support;

class SmsPhone
{
    public static function mask(?string $phone): string
    {
        if ($phone === null || $phone === '') {
            return '***';
        }

        $length = strlen($phone);
        if ($length <= 6) {
            return str_repeat('*', $length);
        }

        return substr($phone, 0, 4).str_repeat('*', max(0, $length - 6)).substr($phone, -2);
    }

    public static function stripFromPayload(mixed $value): mixed
    {
        if (is_array($value)) {
            $clean = [];
            foreach ($value as $key => $item) {
                if (is_string($key) && preg_match('/phone|msisdn|from|to|mobile/i', $key)) {
                    $clean[$key] = '[removed]';

                    continue;
                }
                $clean[$key] = self::stripFromPayload($item);
            }

            return $clean;
        }

        if (is_string($value) && preg_match('/\+?\d{8,15}/', $value)) {
            return preg_replace('/\+?\d{8,15}/', '[removed]', $value);
        }

        return $value;
    }
}
