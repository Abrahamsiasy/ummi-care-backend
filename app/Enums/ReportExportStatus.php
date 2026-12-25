<?php

namespace App\Enums;

enum ReportExportStatus: string
{
    case Queued = 'queued';
    case Ready = 'ready';
    case Failed = 'failed';
    case Expired = 'expired';
}
