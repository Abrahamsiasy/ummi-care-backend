<?php

namespace App\Enums;

enum ComplianceStatus: string
{
    case Complete = 'complete';
    case Pending = 'pending';
    case Missing = 'missing';
    case Expired = 'expired';
}
