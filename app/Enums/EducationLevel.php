<?php

namespace App\Enums;

enum EducationLevel: string
{
    case None = 'none';
    case Primary = 'primary';
    case Secondary = 'secondary';
    case Tertiary = 'tertiary';
    case NotStated = 'not_stated';
}
