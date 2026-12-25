<?php

namespace App\Enums;

enum PregnancyEndReason: string
{
    case Miscarriage = 'miscarriage';
    case Ectopic = 'ectopic';
    case Other = 'other';
}
