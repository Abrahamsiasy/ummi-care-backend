<?php

namespace App\Models;

use App\Enums\InfoSource;
use App\Enums\RecordStatus;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\HealthConditionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class HealthCondition extends Model
{
    /** @use HasFactory<HealthConditionFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => RecordStatus::class,
            'source' => InfoSource::class,
            'diagnosed_date' => 'date',
            'resolved_date' => 'date',
            'on_treatment' => 'boolean',
            'is_restricted' => 'boolean',
            'details' => 'encrypted',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ConditionType::class, 'condition_type_id');
    }
}
