<?php

namespace App\Enums;

enum MotherAccountStatus: string
{
    case Active = 'active';
    case Locked = 'locked';
    case Disabled = 'disabled';
}
