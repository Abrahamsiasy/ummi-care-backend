<?php

namespace App\Models;

use App\Enums\RecordStatus;
use App\Enums\Severity;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\ComplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Complication extends Model
{
    /** @use HasFactory<ComplicationFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'severity' => Severity::class,
            'status' => RecordStatus::class,
            'detected_date' => 'date',
            'resolved_date' => 'date',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ComplicationType::class, 'complication_type_id');
    }

    public function pregnancy(): BelongsTo
    {
        return $this->belongsTo(Pregnancy::class);
    }
}
