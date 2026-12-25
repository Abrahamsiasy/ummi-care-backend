<?php

namespace App\Enums;

enum ReferralAppliesTo: string
{
    case Mother = 'mother';
    case Baby = 'baby';
    case Both = 'both';
}
