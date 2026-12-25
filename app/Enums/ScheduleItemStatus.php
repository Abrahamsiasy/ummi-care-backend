<?php

namespace App\Enums;

enum ScheduleItemStatus: string
{
    case Upcoming = 'upcoming';
    case Due = 'due';
    case Completed = 'completed';
    case Missed = 'missed';
    case Cancelled = 'cancelled';

    public function isOpen(): bool
    {
        return in_array($this, [self::Upcoming, self::Due, self::Missed], true);
    }
}
