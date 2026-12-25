<?php

namespace App\Models;

use App\Enums\BabySex;
use App\Enums\BabyStatus;
use App\Enums\BirthOutcome;
use App\Enums\FeedingType;
use App\Enums\ScheduleGenerationStatus;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\BabyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Baby extends Model
{
    /** @use HasFactory<BabyFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'birth_outcome' => BirthOutcome::class,
            'sex' => BabySex::class,
            'birth_date' => 'date',
            'is_preterm' => 'boolean',
            'is_low_birth_weight' => 'boolean',
            'birth_length_cm' => 'decimal:1',
            'head_circumference_cm' => 'decimal:1',
            'cried_at_birth' => 'boolean',
            'needed_resuscitation' => 'boolean',
            'breastfed_within_1_hour' => 'boolean',
            'birth_defects_present' => 'boolean',
            'current_feeding_type' => FeedingType::class,
            'no_known_allergies' => 'boolean',
            'status' => BabyStatus::class,
            'schedule_status' => ScheduleGenerationStatus::class,
            'death_date' => 'date',
            'death_cause' => 'encrypted',
            'caregiver_phone' => 'encrypted',
            'birth_registration_done' => 'boolean',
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

    public function displayName(): string
    {
        $name = trim(($this->first_name ?? '').' '.($this->last_name ?? ''));

        return $name !== '' ? $name : ($this->baby_number ?? __('babies.unnamed'));
    }

    public function ageDays(?\DateTimeInterface $on = null): int
    {
        $on ??= now();

        return (int) $this->birth_date->diffInDays($on, false);
    }

    public function isLiveBirth(): bool
    {
        return $this->birth_outcome === BirthOutcome::LiveBirth;
    }

    public function isFollowed(): bool
    {
        return $this->isLiveBirth() && $this->status !== BabyStatus::NotApplicable;
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Mother::class);
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function growthMeasurements(): HasMany
    {
        return $this->hasMany(GrowthMeasurement::class)->orderBy('measured_on');
    }

    public function illnesses(): HasMany
    {
        return $this->hasMany(Illness::class)->orderByDesc('onset_date');
    }

    public function conditions(): MorphMany
    {
        return $this->morphMany(HealthCondition::class, 'subject');
    }

    public function allergies(): MorphMany
    {
        return $this->morphMany(Allergy::class, 'subject');
    }

    public function medications(): MorphMany
    {
        return $this->morphMany(Medication::class, 'subject');
    }

    public function complications(): MorphMany
    {
        return $this->morphMany(Complication::class, 'subject');
    }

    public function vaccinations(): MorphMany
    {
        return $this->morphMany(Vaccination::class, 'subject');
    }

    public function scheduleItems(): MorphMany
    {
        return $this->morphMany(ScheduleItem::class, 'subject');
    }
}
