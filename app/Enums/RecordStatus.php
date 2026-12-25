<?php

namespace App\Enums;

enum RecordStatus: string
{
    case Active = 'active';
    case Resolved = 'resolved';
    case Unknown = 'unknown';
}
