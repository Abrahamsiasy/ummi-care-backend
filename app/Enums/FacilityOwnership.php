<?php

namespace App\Enums;

enum FacilityOwnership: string
{
    case Government = 'government';
    case Ngo = 'ngo';
    case FaithBased = 'faith_based';
    case Private = 'private';
    case Other = 'other';
}
