<?php

namespace App\Enums;

enum BreastCondition: string
{
    case Normal = 'normal';
    case Engorged = 'engorged';
    case CrackedNipples = 'cracked_nipples';
    case Mastitis = 'mastitis';
}
