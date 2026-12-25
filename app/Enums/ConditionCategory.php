<?php

namespace App\Enums;

enum ConditionCategory: string
{
    case Chronic = 'chronic';
    case Infection = 'infection';
    case MentalHealth = 'mental_health';
    case DisabilityInjury = 'disability_injury';
    case Congenital = 'congenital';
    case Other = 'other';
}
