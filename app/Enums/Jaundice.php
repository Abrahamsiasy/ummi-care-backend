<?php

namespace App\Enums;

enum Jaundice: string
{
    case None = 'none';
    case FaceOnly = 'face_only';
    case Body = 'body';
    case PalmsAndSoles = 'palms_and_soles';
}
