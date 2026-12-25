<?php

namespace App\Enums;

enum Severity: string
{
    case Mild = 'mild';
    case Moderate = 'moderate';
    case Severe = 'severe';
    case Unknown = 'unknown';
}
