<?php

namespace App\Enums;

enum FollowupStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
    case ClosedUnreachable = 'closed_unreachable';
}
