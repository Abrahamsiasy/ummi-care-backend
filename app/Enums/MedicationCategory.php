<?php

namespace App\Enums;

enum MedicationCategory: string
{
    case Supplement = 'supplement';
    case Antimalarial = 'antimalarial';
    case Antiretroviral = 'antiretroviral';
    case Antibiotic = 'antibiotic';
    case Antihypertensive = 'antihypertensive';
    case Analgesic = 'analgesic';
    case TraditionalHerbal = 'traditional_herbal';
    case Other = 'other';
}
