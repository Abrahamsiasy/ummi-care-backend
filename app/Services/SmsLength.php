<?php

namespace App\Services;

use App\Enums\SmsEncoding;

class SmsLength
{
    public const PLACEHOLDER_LENGTH = 20;

    /**
     * @return array{characters: int, parts: int, encoding: string, warn: bool}
     */
    public static function measure(string $body, SmsEncoding $encoding): array
    {
        $expanded = preg_replace('/\{[a-z_]+\}/', str_repeat('x', self::PLACEHOLDER_LENGTH), $body) ?? $body;
        $characters = mb_strlen($expanded);

        if ($encoding === SmsEncoding::Gsm7) {
            $parts = $characters <= 160 ? 1 : (int) ceil($characters / 153);
        } else {
            $parts = $characters <= 70 ? 1 : (int) ceil($characters / 67);
        }

        return [
            'characters' => $characters,
            'parts' => max(1, $parts),
            'encoding' => $encoding->value,
            'warn' => $parts > 2,
        ];
    }
}
