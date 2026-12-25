<?php

namespace App\Enums;

enum WoundStatus: string
{
    case HealingWell = 'healing_well';
    case Infected = 'infected';
    case NotApplicable = 'not_applicable';
}
