<?php

namespace App\Enums;

enum PlannedDeliveryPlace: string
{
    case Facility = 'facility';
    case Home = 'home';
    case Undecided = 'undecided';
}
