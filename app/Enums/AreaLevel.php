<?php

namespace App\Enums;

enum AreaLevel: string
{
    case State = 'state';
    case County = 'county';
    case Payam = 'payam';
    case Boma = 'boma';
    case Village = 'village';

    public function rank(): int
    {
        return match ($this) {
            self::State => 1,
            self::County => 2,
            self::Payam => 3,
            self::Boma => 4,
            self::Village => 5,
        };
    }
}
