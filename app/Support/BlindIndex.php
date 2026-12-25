<?php

namespace App\Support;

class BlindIndex
{
    public static function hash(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $key = (string) config('app.blind_index_key');

        return hash_hmac('sha256', $value, $key);
    }
}
