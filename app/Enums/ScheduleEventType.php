<?php

namespace App\Enums;

enum ScheduleEventType: string
{
    case AncContact = 'anc_contact';
    case DeliveryDue = 'delivery_due';
    case PncContact = 'pnc_contact';
    case BabyCheckup = 'baby_checkup';
    case VaccineDose = 'vaccine_dose';
    case Other = 'other';
}
