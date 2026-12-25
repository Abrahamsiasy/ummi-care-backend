<?php

namespace App\Models;

use App\Enums\ReferralOutcome;
use App\Enums\ReferralStatus;
use App\Enums\ReferralUrgency;
use App\Enums\TransportType;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\ReferralFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Referral extends Model
{
    /** @use HasFactory<ReferralFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'urgency' => ReferralUrgency::class,
            'referred_at' => 'datetime',
            'transport' => TransportType::class,
            'follow_up_due_date' => 'date',
            'status' => ReferralStatus::class,
            'status_updated_at' => 'datetime',
            'outcome' => ReferralOutcome::class,
            'closed_at' => 'datetime',
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('mother', fn (Builder $mother) => $mother->visibleTo($user));
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Mother::class);
    }

    public function baby(): BelongsTo
    {
        return $this->belongsTo(Baby::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function fromFacility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'from_facility_id');
    }

    public function toFacility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'to_facility_id');
    }

    public function reason(): BelongsTo
    {
        return $this->belongsTo(ReferralReason::class, 'referral_reason_id');
    }

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }
}
