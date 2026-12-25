<?php

namespace App\Enums;

enum ScheduleCompletedBy: string
{
    case Visit = 'visit';
    case Vaccination = 'vaccination';
    case Delivery = 'delivery';
    case Manual = 'manual';
}
