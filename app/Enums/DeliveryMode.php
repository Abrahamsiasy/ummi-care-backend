<?php

namespace App\Enums;

enum DeliveryMode: string
{
    case SpontaneousVaginal = 'spontaneous_vaginal';
    case AssistedVaginal = 'assisted_vaginal';
    case BreechVaginal = 'breech_vaginal';
    case Caesarean = 'caesarean';
    case Unknown = 'unknown';
}
