<?php

namespace App\Enums;

enum BabyStatus: string
{
    case Alive = 'alive';
    case Died = 'died';
    case TransferredOut = 'transferred_out';
    case LostToFollowUp = 'lost_to_follow_up';
    case NotApplicable = 'not_applicable';
}
