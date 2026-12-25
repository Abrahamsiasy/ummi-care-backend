<?php

namespace App\Enums;

enum RegistrationChannel: string
{
    case Dashboard = 'dashboard';
    case MidwifeApp = 'midwife_app';
    case SelfRegistration = 'self_registration';
}
