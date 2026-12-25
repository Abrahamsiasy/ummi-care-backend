<?php

namespace App\Enums;

enum MedicationForm: string
{
    case Tablet = 'tablet';
    case Capsule = 'capsule';
    case Syrup = 'syrup';
    case Injection = 'injection';
    case Drops = 'drops';
    case Other = 'other';
}
