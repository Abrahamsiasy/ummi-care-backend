<?php

namespace App\Enums;

enum FeedingType: string
{
    case ExclusiveBreastfeeding = 'exclusive_breastfeeding';
    case Mixed = 'mixed';
    case ReplacementOnly = 'replacement_only';
    case NotFeeding = 'not_feeding';
    case Unknown = 'unknown';
}
