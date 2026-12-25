<?php

namespace App\Enums;

enum BirthOutcome: string
{
    case LiveBirth = 'live_birth';
    case Stillbirth = 'stillbirth';
}
