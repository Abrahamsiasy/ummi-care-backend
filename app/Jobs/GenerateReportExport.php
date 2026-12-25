<?php

namespace App\Jobs;

use App\Models\ReportExport;
use App\Services\ReportExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateReportExport implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $exportId) {}

    public function handle(ReportExportService $exports): void
    {
        $export = ReportExport::query()->find($this->exportId);
        if (! $export) {
            return;
        }

        $exports->generate($export);
    }
}
