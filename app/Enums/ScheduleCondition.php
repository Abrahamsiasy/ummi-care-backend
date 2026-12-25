<?php

namespace App\Enums;

enum ScheduleCondition: string
{
    case Always = 'always';
    case HighRiskOnly = 'high_risk_only';
    case NotHighRisk = 'not_high_risk';
}
