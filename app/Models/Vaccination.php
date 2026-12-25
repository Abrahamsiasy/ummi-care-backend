<?php

namespace App\Models;

use App\Enums\VaccinationSource;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\VaccinationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Vaccination extends Model
{
    /** @use HasFactory<VaccinationFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'source' => VaccinationSource::class,
            'given_date' => 'date',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function vaccine(): BelongsTo
    {
        return $this->belongsTo(Vaccine::class);
    }
}
