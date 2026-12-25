<?php

namespace App\Enums;

enum SyncConflictStatus: string
{
    case Open = 'open';
    case KeptServer = 'kept_server';
    case AppliedClient = 'applied_client';
    case Edited = 'edited';
}
