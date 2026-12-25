<?php

namespace App\Enums;

enum MotherDeliveryOutcome: string
{
    case Well = 'well';
    case Complication = 'complication';
    case Referred = 'referred';
    case Died = 'died';
}
