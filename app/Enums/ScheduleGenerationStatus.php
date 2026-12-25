<?php

namespace App\Enums;

enum ScheduleGenerationStatus: string
{
    case Pending = 'pending';
    case Generated = 'generated';
    case NotNeeded = 'not_needed';
}
