<?php

namespace App\Enums;

enum BillingPlan: string
{
    case PerClinic = 'per_clinic';
    case PerMother = 'per_mother';
}
