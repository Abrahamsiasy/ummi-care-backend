<?php

namespace App\Enums;

enum LabPerformedAt: string
{
    case PointOfCare = 'point_of_care';
    case Laboratory = 'laboratory';
    case OtherFacility = 'other_facility';
}
