<?php

namespace App\Enums;

enum TreatedAt: string
{
    case Home = 'home';
    case ProjectVisit = 'project_visit';
    case Facility = 'facility';
    case NotTreated = 'not_treated';
}
