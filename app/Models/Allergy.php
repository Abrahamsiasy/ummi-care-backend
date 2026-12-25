<?php

namespace App\Models;

use App\Enums\Severity;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\AllergyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Allergy extends Model
{
    /** @use HasFactory<AllergyFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'severity' => Severity::class,
            'noted_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(AllergyType::class, 'allergy_type_id');
    }
}
