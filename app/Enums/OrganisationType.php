<?php

namespace App\Enums;

enum OrganisationType: string
{
    case Ngo = 'ngo';
    case DonorProgram = 'donor_program';
    case PrivateClinic = 'private_clinic';
    case Other = 'other';
}
