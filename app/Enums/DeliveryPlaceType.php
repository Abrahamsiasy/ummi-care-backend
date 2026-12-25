<?php

namespace App\Enums;

enum DeliveryPlaceType: string
{
    case Facility = 'facility';
    case Home = 'home';
    case OnTheWay = 'on_the_way';
    case Other = 'other';
}
