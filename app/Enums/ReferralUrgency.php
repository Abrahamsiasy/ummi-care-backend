<?php

namespace App\Enums;

enum ReferralUrgency: string
{
    case Routine = 'routine';
    case Urgent = 'urgent';
    case Emergency = 'emergency';
}
