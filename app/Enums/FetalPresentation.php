<?php

namespace App\Enums;

enum FetalPresentation: string
{
    case Cephalic = 'cephalic';
    case Breech = 'breech';
    case Transverse = 'transverse';
    case Unknown = 'unknown';
}
