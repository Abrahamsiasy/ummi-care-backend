<?php

namespace App\Enums;

enum MedicationStatus: string
{
    case Active = 'active';
    case Stopped = 'stopped';
    case Completed = 'completed';
}
