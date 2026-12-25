<?php

namespace App\Enums;

enum ReferralOutcome: string
{
    case TreatedDischarged = 'treated_discharged';
    case Admitted = 'admitted';
    case Delivered = 'delivered';
    case ReferredOn = 'referred_on';
    case Died = 'died';
    case Unknown = 'unknown';
}
