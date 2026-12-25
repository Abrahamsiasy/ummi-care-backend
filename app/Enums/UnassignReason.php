<?php

namespace App\Enums;

enum UnassignReason: string
{
    case Reassigned = 'reassigned';
    case CoverEnded = 'cover_ended';
    case MidwifeLeft = 'midwife_left';
    case Transferred = 'transferred';
    case MotherInactive = 'mother_inactive';
    case Other = 'other';
}
