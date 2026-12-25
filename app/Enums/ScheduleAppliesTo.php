<?php

namespace App\Enums;

enum ScheduleAppliesTo: string
{
    case Pregnancy = 'pregnancy';
    case PostnatalMother = 'postnatal_mother';
    case Baby = 'baby';
}
