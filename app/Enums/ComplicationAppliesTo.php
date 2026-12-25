<?php

namespace App\Enums;

enum ComplicationAppliesTo: string
{
    case Pregnancy = 'pregnancy';
    case Delivery = 'delivery';
    case PostnatalMother = 'postnatal_mother';
    case Baby = 'baby';
}
