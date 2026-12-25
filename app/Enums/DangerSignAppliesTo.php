<?php

namespace App\Enums;

enum DangerSignAppliesTo: string
{
    case Pregnancy = 'pregnancy';
    case PostnatalMother = 'postnatal_mother';
    case Newborn = 'newborn';
    case Child = 'child';
}
