<?php

namespace App\Models;

use App\Enums\MeasurementSource;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\GrowthMeasurementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrowthMeasurement extends Model
{
    /** @use HasFactory<GrowthMeasurementFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    /** @var list<string> */
    public array $warnings = [];

    protected function casts(): array
    {
        return [
            'measured_on' => 'date',
            'weight_kg' => 'decimal:2',
            'length_cm' => 'decimal:1',
            'head_circumference_cm' => 'decimal:1',
            'muac_cm' => 'decimal:1',
            'source' => MeasurementSource::class,
            'weight_for_age_z' => 'decimal:2',
            'length_for_age_z' => 'decimal:2',
            'weight_for_length_z' => 'decimal:2',
        ];
    }

    public function baby(): BelongsTo
    {
        return $this->belongsTo(Baby::class);
    }

    public function measuredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'measured_by');
    }
}
