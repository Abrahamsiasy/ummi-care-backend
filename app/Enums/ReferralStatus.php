<?php

namespace App\Enums;

enum ReferralStatus: string
{
    case Referred = 'referred';
    case Arrived = 'arrived';
    case NotArrived = 'not_arrived';
    case Declined = 'declined';
    case Unknown = 'unknown';
}
