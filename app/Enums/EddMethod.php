<?php

namespace App\Enums;

enum EddMethod: string
{
    case Lmp = 'lmp';
    case Ultrasound = 'ultrasound';
    case FundalHeight = 'fundal_height';
    case MotherEstimate = 'mother_estimate';
}
