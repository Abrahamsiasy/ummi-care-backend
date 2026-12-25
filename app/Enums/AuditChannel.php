<?php

namespace App\Enums;

enum AuditChannel: string
{
    case Web = 'web';
    case Api = 'api';
    case System = 'system';
    case Cli = 'cli';
}
