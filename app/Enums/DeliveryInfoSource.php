<?php

namespace App\Enums;

enum DeliveryInfoSource: string
{
    case RecordedAtBirth = 'recorded_at_birth';
    case FacilityRecord = 'facility_record';
    case MotherReport = 'mother_report';
}
