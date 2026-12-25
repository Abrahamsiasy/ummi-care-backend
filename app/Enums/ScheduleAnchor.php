<?php

namespace App\Enums;

enum ScheduleAnchor: string
{
    case Lmp = 'lmp';
    case Edd = 'edd';
    case DeliveryDate = 'delivery_date';
    case BirthDate = 'birth_date';
}
