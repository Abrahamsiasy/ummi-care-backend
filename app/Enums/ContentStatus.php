<?php

namespace App\Enums;

enum ContentStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case Retired = 'retired';
}
