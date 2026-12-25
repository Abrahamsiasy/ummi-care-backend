<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\ExportFormat;
use App\Enums\ReportExportStatus;
use App\Enums\ReportKey;
use App\Jobs\GenerateReportExport;
use App\Models\ReportExport;
use App\Models\User;
use App\Support\DashboardFilters;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportExportService
{
    public function __construct(
        private ReportQueryService $reports,
        private AuditLogger $audit,
        private DashboardScope $scope,
    ) {}

    public function queue(User $user, ReportKey $key, DashboardFilters $filters, ExportFormat $format): ReportExport
    {
        $payload = $filters->toArray();
        $payload['format'] = $format->value;

        $export = ReportExport::query()->create([
            'user_id' => $user->id,
            'report_key' => $key,
            'filters' => $payload,
            'status' => ReportExportStatus::Queued,
        ]);

        $this->audit->write(AuditAction::Exported, $export, null, [
            'report_key' => $key->value,
            'filters' => $payload,
        ]);

        GenerateReportExport::dispatch($export->id);

        return $export->fresh();
    }

    public function generate(ReportExport $export): void
    {
        $user = $export->user()->first();
        if (! $user) {
            $export->update(['status' => ReportExportStatus::Failed]);

            return;
        }

        try {
            $filters = $this->filtersFromExport($export);
            $format = $export->format();
            $rows = $this->reports->exportRows($user, $export->report_key, $filters);
            $headers = $rows === [] ? [__('reports.metric'), __('reports.value')] : array_keys($rows[0]);

            $path = 'report-exports/'.$export->id.'.'.$format->value;
            $contents = match ($format) {
                ExportFormat::Csv => $this->csv($headers, $rows),
                ExportFormat::Xlsx => $this->xlsx($headers, $rows),
                ExportFormat::Pdf => $this->pdf($user, $export, $filters, $headers, $rows),
            };

            Storage::disk('private')->put($path, $contents);

            $export->update([
                'status' => ReportExportStatus::Ready,
                'file_path' => $path,
                'rows_count' => count($rows),
                'expires_at' => now()->addDay(),
            ]);
        } catch (\Throwable) {
            $export->update(['status' => ReportExportStatus::Failed]);
        }
    }

    public function expire(): int
    {
        $count = 0;
        $exports = ReportExport::query()
            ->where('status', ReportExportStatus::Ready)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($exports as $export) {
            if ($export->file_path && Storage::disk('private')->exists($export->file_path)) {
                Storage::disk('private')->delete($export->file_path);
            }
            $export->update([
                'status' => ReportExportStatus::Expired,
                'file_path' => null,
            ]);
            $count++;
        }

        return $count;
    }

    public function downloadPath(ReportExport $export): ?string
    {
        if (! $export->isDownloadable() || ! $export->file_path) {
            return null;
        }

        if (! Storage::disk('private')->exists($export->file_path)) {
            return null;
        }

        return Storage::disk('private')->path($export->file_path);
    }

    public function filtersFromExport(ReportExport $export): DashboardFilters
    {
        $filters = $export->filters ?? [];

        return new DashboardFilters(
            (string) ($filters['from'] ?? now()->startOfMonth()->toDateString()),
            (string) ($filters['to'] ?? now()->endOfMonth()->toDateString()),
            isset($filters['facility_id']) ? (int) $filters['facility_id'] : null,
            isset($filters['area_id']) ? (int) $filters['area_id'] : null,
            isset($filters['format']) ? (string) $filters['format'] : null,
            isset($filters['month']) ? (string) $filters['month'] : null,
        );
    }

    /**
     * @param  list<string>  $headers
     * @param  list<array<string, mixed>>  $rows
     */
    private function csv(array $headers, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            $line = [];
            foreach ($headers as $header) {
                $line[] = $row[$header] ?? '';
            }
            fputcsv($handle, $line);
        }
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csv;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<array<string, mixed>>  $rows
     */
    private function xlsx(array $headers, array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headers, null, 'A1');
        $line = 2;
        foreach ($rows as $row) {
            $values = [];
            foreach ($headers as $header) {
                $values[] = $row[$header] ?? '';
            }
            $sheet->fromArray($values, null, 'A'.$line);
            $line++;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        (new Xlsx($spreadsheet))->save($tmp);
        $contents = file_get_contents($tmp) ?: '';
        @unlink($tmp);

        return $contents;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<array<string, mixed>>  $rows
     */
    private function pdf(User $user, ReportExport $export, DashboardFilters $filters, array $headers, array $rows): string
    {
        $report = $this->reports->run($user, $export->report_key, $filters);

        return Pdf::loadView('reports.pdf', [
            'title' => $report['title'],
            'filters' => $filters,
            'headers' => $headers,
            'rows' => $rows,
            'partner' => $this->scope->isPartner($user),
        ])->output();
    }
}
