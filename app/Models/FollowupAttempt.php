<?php

namespace App\Models;

use App\Enums\FollowupMethod;
use App\Enums\FollowupOutcome;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\FollowupAttemptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowupAttempt extends Model
{
    /** @use HasFactory<FollowupAttemptFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'attempted_at' => 'datetime',
            'method' => FollowupMethod::class,
            'outcome' => FollowupOutcome::class,
            'new_appointment_date' => 'date',
        ];
    }

    public function followup(): BelongsTo
    {
        return $this->belongsTo(MissedVisitFollowup::class, 'missed_visit_followup_id');
    }

    public function reason(): BelongsTo
    {
        return $this->belongsTo(MissedVisitReason::class, 'missed_visit_reason_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
