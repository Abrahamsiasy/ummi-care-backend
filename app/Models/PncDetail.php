<?php

namespace App\Models;

use App\Enums\BreastCondition;
use App\Enums\FeedingType;
use App\Enums\PostpartumBleeding;
use App\Enums\WoundStatus;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\PncDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PncDetail extends Model
{
    /** @use HasFactory<PncDetailFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'temperature_c' => 'decimal:1',
            'bleeding' => PostpartumBleeding::class,
            'wound_status' => WoundStatus::class,
            'breast_condition' => BreastCondition::class,
            'breastfeeding' => FeedingType::class,
            'mood_concern' => 'boolean',
            'mood_notes' => 'encrypted',
            'family_planning_counselled' => 'boolean',
            'family_planning_method' => 'encrypted',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }
}
