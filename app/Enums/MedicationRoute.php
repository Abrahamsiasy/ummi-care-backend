<?php

namespace App\Enums;

enum MedicationRoute: string
{
    case Oral = 'oral';
    case Injection = 'injection';
    case Topical = 'topical';
    case Vaginal = 'vaginal';
    case Other = 'other';
}
