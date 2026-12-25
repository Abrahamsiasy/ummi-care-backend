<?php

namespace App\Models;

use App\Enums\Oedema;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\AncDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AncDetail extends Model
{
    /** @use HasFactory<AncDetailFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'temperature_c' => 'decimal:1',
            'weight_kg' => 'decimal:2',
            'height_cm' => 'decimal:1',
            'muac_cm' => 'decimal:1',
            'fundal_height_cm' => 'decimal:1',
            'oedema' => Oedema::class,
            'pallor' => 'boolean',
            'birth_plan_discussed' => 'boolean',
            'uses_bed_net' => 'boolean',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function fetalObservations(): HasMany
    {
        return $this->hasMany(AncFetalObservation::class);
    }
}
