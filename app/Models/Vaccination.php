<?php

namespace App\Models;

use App\Enums\VaccinationSource;
use App\Models\Concerns\HasClinicalRecord;
use App\Services\ScheduleService;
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

    public function scheduleItem(): BelongsTo
    {
        return $this->belongsTo(ScheduleItem::class);
    }

    protected static function booted(): void
    {
        static::deleted(function (Vaccination $vaccination): void {
            app(ScheduleService::class)->undoVaccination($vaccination);
        });
    }
}
