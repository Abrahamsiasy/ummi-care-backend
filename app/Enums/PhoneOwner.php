<?php

namespace App\Enums;

enum PhoneOwner: string
{
    case Own = 'own';
    case Partner = 'partner';
    case Relative = 'relative';
    case Neighbour = 'neighbour';
    case Other = 'other';
}
