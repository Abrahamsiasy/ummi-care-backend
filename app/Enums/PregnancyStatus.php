<?php

namespace App\Enums;

enum PregnancyStatus: string
{
    case Active = 'active';
    case Delivered = 'delivered';
    case EndedEarly = 'ended_early';
    case TransferredOut = 'transferred_out';
    case LostToFollowUp = 'lost_to_follow_up';
}
