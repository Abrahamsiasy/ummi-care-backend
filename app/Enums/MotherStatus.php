<?php

namespace App\Enums;

enum MotherStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case TransferredOut = 'transferred_out';
    case LostToFollowUp = 'lost_to_follow_up';
    case Deceased = 'deceased';
}
