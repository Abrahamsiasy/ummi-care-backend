<?php

namespace App\Enums;

enum AllergyCategory: string
{
    case Medicine = 'medicine';
    case Food = 'food';
    case Environmental = 'environmental';
    case Other = 'other';
}
