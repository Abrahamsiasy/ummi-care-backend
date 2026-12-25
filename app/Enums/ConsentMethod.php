<?php

namespace App\Enums;

enum ConsentMethod: string
{
    case VerbalWitnessed = 'verbal_witnessed';
    case SignedPaper = 'signed_paper';
    case Thumbprint = 'thumbprint';
    case AppCheckbox = 'app_checkbox';
}
