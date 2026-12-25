<?php

namespace App\Enums;

enum MedicationFrequency: string
{
    case OnceDaily = 'once_daily';
    case TwiceDaily = 'twice_daily';
    case ThreeTimesDaily = 'three_times_daily';
    case FourTimesDaily = 'four_times_daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case AsNeeded = 'as_needed';
    case SingleDose = 'single_dose';
    case Other = 'other';
}
