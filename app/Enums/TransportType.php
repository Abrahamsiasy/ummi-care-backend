<?php

namespace App\Enums;

enum TransportType: string
{
    case None = 'none';
    case Family = 'family';
    case Ambulance = 'ambulance';
    case ProjectTransport = 'project_transport';
    case PublicTransport = 'public_transport';
    case Other = 'other';
}
