<?php

namespace App\Enums;

enum MaritalStatus: string
{
    case Single = 'single';
    case Married = 'married';
    case Widowed = 'widowed';
    case DivorcedSeparated = 'divorced_separated';
    case NotStated = 'not_stated';
}
