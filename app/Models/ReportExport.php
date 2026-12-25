<?php

namespace App\Models;

use App\Enums\ExportFormat;
use App\Enums\ReportExportStatus;
use App\Enums\ReportKey;
use Database\Factories\ReportExportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportExport extends Model
{
    /** @use HasFactory<ReportExportFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'report_key' => ReportKey::class,
            'filters' => 'array',
            'status' => ReportExportStatus::class,
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isDownloadable(): bool
    {
        return $this->status === ReportExportStatus::Ready
            && $this->file_path
            && $this->expires_at
            && $this->expires_at->isFuture();
    }

    public function format(): ExportFormat
    {
        $format = $this->filters['format'] ?? ExportFormat::Csv->value;

        return ExportFormat::tryFrom((string) $format) ?? ExportFormat::Csv;
    }
}
