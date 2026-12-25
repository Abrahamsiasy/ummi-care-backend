<?php

namespace App\Enums;

enum PartnerType: string
{
    case Ngo = 'ngo';
    case Government = 'government';
    case UnAgency = 'un_agency';
    case Donor = 'donor';
    case Private = 'private';
    case Other = 'other';
}
