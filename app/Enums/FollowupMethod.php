<?php

namespace App\Enums;

enum FollowupMethod: string
{
    case PhoneCall = 'phone_call';
    case HomeVisit = 'home_visit';
    case Sms = 'sms';
    case ViaContactPerson = 'via_contact_person';
}
