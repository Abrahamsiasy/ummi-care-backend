<?php

namespace App\Enums;

enum VisitLocation: string
{
    case Facility = 'facility';
    case Home = 'home';
    case Outreach = 'outreach';
}
