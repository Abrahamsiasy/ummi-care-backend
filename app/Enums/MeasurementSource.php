<?php

namespace App\Enums;

enum MeasurementSource: string
{
    case ProjectVisit = 'project_visit';
    case FacilityRecord = 'facility_record';
    case Card = 'card';
}
