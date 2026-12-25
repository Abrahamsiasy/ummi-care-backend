<?php

namespace App\Enums;

enum PrescriberType: string
{
    case ProjectStaff = 'project_staff';
    case OtherClinician = 'other_clinician';
    case Pharmacy = 'pharmacy';
    case SelfOrTraditional = 'self_or_traditional';
    case Unknown = 'unknown';
}
