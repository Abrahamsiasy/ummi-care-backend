<?php

namespace App\Support;

class SmsParts
{
    public static function count(string $text): int
    {
        if ($text === '') {
            return 1;
        }

        if (self::isGsm7($text)) {
            $length = strlen($text);

            return $length <= 160 ? 1 : (int) ceil($length / 153);
        }

        $length = mb_strlen($text);

        return $length <= 70 ? 1 : (int) ceil($length / 67);
    }

    public static function isGsm7(string $text): bool
    {
        return (bool) preg_match('/^[@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,\-.\/0-9:;<=>?¡A-ZÄÖÑܧ¿a-zäöñüà^{}\\\\\\[~\\]|€]*$/u', $text);
    }
}
