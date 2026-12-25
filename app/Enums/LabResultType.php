<?php

namespace App\Enums;

enum LabResultType: string
{
    case PositiveNegative = 'positive_negative';
    case Numeric = 'numeric';
    case Select = 'select';
    case Text = 'text';
}
