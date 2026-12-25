<?php

namespace App\Models;

use App\Enums\VisitLocation;
use App\Enums\VisitType;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\VisitFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Visit extends Model
{
    /** @use HasFactory<VisitFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'visit_type' => VisitType::class,
            'visit_date' => 'date',
            'location_type' => VisitLocation::class,
            'client_recorded_at' => 'datetime',
            'has_danger_signs' => 'boolean',
            'has_alerts' => 'boolean',
            'counselling_topics' => 'array',
            'next_visit_date' => 'date',
            'recorded_late' => 'boolean',
            'is_possible_duplicate' => 'boolean',
            'duplicate_reviewed_at' => 'datetime',
            'amended_at' => 'datetime',
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('mother', fn (Builder $mother) => $mother->visibleTo($user));
    }

    public function isVisibleTo(User $user): bool
    {
        return self::query()->visibleTo($user)->whereKey($this->id)->exists();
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

    public function pregnancy(): BelongsTo
    {
        return $this->belongsTo(Pregnancy::class);
    }

    public function scheduleItem(): BelongsTo
    {
        return $this->belongsTo(ScheduleItem::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by_user_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function ancDetail(): HasOne
    {
        return $this->hasOne(AncDetail::class);
    }

    public function pncDetail(): HasOne
    {
        return $this->hasOne(PncDetail::class);
    }

    public function babyCheckupDetail(): HasOne
    {
        return $this->hasOne(BabyCheckupDetail::class);
    }

    public function dangerSigns(): HasMany
    {
        return $this->hasMany(VisitDangerSign::class);
    }

    public function labResults(): HasMany
    {
        return $this->hasMany(LabResult::class);
    }

    public function vaccinations(): HasMany
    {
        return $this->hasMany(Vaccination::class);
    }

    public function medications(): HasMany
    {
        return $this->hasMany(Medication::class, 'source_visit_id');
    }

    public function growthMeasurements(): HasMany
    {
        return $this->hasMany(GrowthMeasurement::class);
    }

    public function complications(): HasMany
    {
        return $this->hasMany(Complication::class);
    }

    public function illnesses(): HasMany
    {
        return $this->hasMany(Illness::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }
}
