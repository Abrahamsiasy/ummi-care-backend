<?php

namespace App\Enums;

enum OrganisationStatus: string
{
    case Prospect = 'prospect';
    case Pilot = 'pilot';
    case Active = 'active';
    case Ended = 'ended';
}
