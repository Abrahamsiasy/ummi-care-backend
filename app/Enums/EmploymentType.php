<?php

namespace App\Enums;

enum EmploymentType: string
{
    case Employee = 'employee';
    case Contract = 'contract';
    case Volunteer = 'volunteer';
    case Seconded = 'seconded';
}
