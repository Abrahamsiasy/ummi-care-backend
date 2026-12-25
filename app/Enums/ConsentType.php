<?php

namespace App\Enums;

enum ConsentType: string
{
    case DataStorage = 'data_storage';
    case Sms = 'sms';
    case DataSharing = 'data_sharing';
    case Photo = 'photo';
}
