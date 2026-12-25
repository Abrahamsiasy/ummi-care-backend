<?php

namespace App\Models;

use App\Enums\LabPerformedAt;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\LabResultFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class LabResult extends Model
{
    /** @use HasFactory<LabResultFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'test_date' => 'date',
            'result_numeric' => 'decimal:2',
            'result_value' => 'encrypted',
            'performed_at' => LabPerformedAt::class,
            'is_restricted' => 'boolean',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(LabTestType::class, 'lab_test_type_id');
    }
}
