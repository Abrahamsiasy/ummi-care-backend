<?php

namespace App\Enums;

enum VisitType: string
{
    case Anc = 'anc';
    case PncMother = 'pnc_mother';
    case BabyCheckup = 'baby_checkup';
    case SickMother = 'sick_mother';
    case SickBaby = 'sick_baby';
}
