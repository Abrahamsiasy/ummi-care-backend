<?php

namespace App\Enums;

enum GrowthIndicator: string
{
    case WeightForAge = 'weight_for_age';
    case LengthForAge = 'length_for_age';
    case WeightForLength = 'weight_for_length';
    case WeightForHeight = 'weight_for_height';
}
