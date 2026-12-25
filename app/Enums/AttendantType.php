<?php

namespace App\Enums;

enum AttendantType: string
{
    case ProjectMidwife = 'project_midwife';
    case OtherSkilled = 'other_skilled';
    case TraditionalBirthAttendant = 'traditional_birth_attendant';
    case FamilyMember = 'family_member';
    case None = 'none';
    case Unknown = 'unknown';
}
