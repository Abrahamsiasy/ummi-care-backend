<?php

namespace App\Enums;

enum Urgency: string
{
    case Routine = 'routine';
    case Urgent = 'urgent';
    case Emergency = 'emergency';
}
