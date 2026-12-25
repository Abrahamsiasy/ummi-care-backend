<?php

namespace App\Models;

use App\Enums\MedicationFrequency;
use App\Enums\MedicationRoute;
use App\Enums\MedicationStatus;
use App\Enums\PrescriberType;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\MedicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Medication extends Model
{
    /** @use HasFactory<MedicationFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'frequency' => MedicationFrequency::class,
            'route' => MedicationRoute::class,
            'status' => MedicationStatus::class,
            'prescriber_type' => PrescriberType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'is_restricted' => 'boolean',
            'dose_amount' => 'decimal:2',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function catalog(): BelongsTo
    {
        return $this->belongsTo(MedicationCatalog::class, 'medication_catalog_id');
    }
}
