<?php

namespace App\Enums;

enum RiskRuleKey: string
{
    case AgeBelow = 'age_below';
    case AgeAbove = 'age_above';
    case PreviousCsectionsAtLeast = 'previous_csections_at_least';
    case PreviousStillbirthsOrNeonatalDeathsAtLeast = 'previous_stillbirths_or_neonatal_deaths_at_least';
    case ParityAtLeast = 'parity_at_least';
    case BirthIntervalMonthsBelow = 'birth_interval_months_below';
    case HasCondition = 'has_condition';
    case MultiplePregnancy = 'multiple_pregnancy';
}
