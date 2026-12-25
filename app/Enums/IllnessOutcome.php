<?php

namespace App\Enums;

enum IllnessOutcome: string
{
    case Recovered = 'recovered';
    case Ongoing = 'ongoing';
    case Referred = 'referred';
    case Died = 'died';
    case Unknown = 'unknown';
}
