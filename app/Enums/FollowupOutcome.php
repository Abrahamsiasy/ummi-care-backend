<?php

namespace App\Enums;

enum FollowupOutcome: string
{
    case ReachedWillCome = 'reached_will_come';
    case ReachedRefused = 'reached_refused';
    case NotReached = 'not_reached';
    case WrongNumber = 'wrong_number';
    case MovedAway = 'moved_away';
    case DeliveredElsewhere = 'delivered_elsewhere';
    case MotherDied = 'mother_died';
    case BabyDied = 'baby_died';
    case Other = 'other';
}
