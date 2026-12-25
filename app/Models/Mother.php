<?php

namespace App\Models;

use App\Enums\BloodGroup;
use App\Enums\ConsentType;
use App\Enums\EducationLevel;
use App\Enums\MaritalStatus;
use App\Enums\MotherStatus;
use App\Enums\PhoneOwner;
use App\Enums\PhoneType;
use App\Enums\RegistrationChannel;
use App\Models\Concerns\HasClinicalRecord;
use App\Services\Access\ScopeResolver;
use Database\Factories\MotherFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Mother extends Model
{
    /** @use HasFactory<MotherFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'dob_estimated' => 'boolean',
            'phone' => 'encrypted',
            'alternate_contact_phone' => 'encrypted',
            'home_directions' => 'encrypted',
            'home_latitude' => 'encrypted',
            'home_longitude' => 'encrypted',
            'can_read_sms' => 'boolean',
            'no_known_allergies' => 'boolean',
            'is_high_risk' => 'boolean',
            'phone_may_be_wrong' => 'boolean',
            'phone_type' => PhoneType::class,
            'phone_owner' => PhoneOwner::class,
            'marital_status' => MaritalStatus::class,
            'education_level' => EducationLevel::class,
            'blood_group' => BloodGroup::class,
            'registration_channel' => RegistrationChannel::class,
            'status' => MotherStatus::class,
            'registration_date' => 'date',
            'deceased_date' => 'date',
            'status_changed_at' => 'datetime',
            'history_recorded_at' => 'datetime',
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $type = app(ScopeResolver::class)->motherScopeType($user);

        return match ($type) {
            'all' => $query,
            'facilities' => $query->whereIn('facility_id', app(ScopeResolver::class)->facilityIdsFor($user) ?: [0]),
            'assigned' => $query->whereHas('activeMidwifeAssignments', fn (Builder $q) => $q->where('midwife_id', $user->id)),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function isVisibleTo(User $user): bool
    {
        return self::query()->visibleTo($user)->whereKey($this->id)->exists();
    }

    public function displayName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function initials(): string
    {
        return strtoupper(substr($this->first_name, 0, 1).substr($this->last_name, 0, 1));
    }

    public function ageYears(): ?int
    {
        if ($this->date_of_birth) {
            return $this->date_of_birth->age;
        }

        return $this->age_years_at_registration;
    }

    public function currentConsent(ConsentType $type): ?Consent
    {
        return $this->consents()->where('consent_type', $type)->latest('id')->first();
    }

    public function hasDataStorageConsent(): bool
    {
        $consent = $this->currentConsent(ConsentType::DataStorage);

        return $consent !== null && $consent->granted && $consent->withdrawn_at === null;
    }

    public function hasSmsConsent(): bool
    {
        $consent = $this->currentConsent(ConsentType::Sms);

        return $consent !== null && $consent->granted && $consent->withdrawn_at === null;
    }

    public function isReadOnly(): bool
    {
        return ! $this->hasDataStorageConsent() || $this->status !== MotherStatus::Active;
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function primaryMidwife(): BelongsTo
    {
        return $this->belongsTo(User::class, 'primary_midwife_id');
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'preferred_language_code', 'code');
    }

    public function account(): HasOne
    {
        return $this->hasOne(MotherAccount::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    public function obstetricHistory(): HasOne
    {
        return $this->hasOne(ObstetricHistory::class);
    }

    public function pregnancies(): HasMany
    {
        return $this->hasMany(Pregnancy::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    public function babies(): HasMany
    {
        return $this->hasMany(Baby::class);
    }

    public function activePregnancy(): HasOne
    {
        return $this->hasOne(Pregnancy::class)->where('status', 'active');
    }

    public function midwifeAssignments(): HasMany
    {
        return $this->hasMany(MotherMidwifeAssignment::class);
    }

    public function activeMidwifeAssignments(): HasMany
    {
        return $this->midwifeAssignments()->whereNull('unassigned_at');
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(MotherTransfer::class);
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

    public function scheduleItems(): HasMany
    {
        return $this->hasMany(ScheduleItem::class);
    }

    public function ownScheduleItems(): MorphMany
    {
        return $this->morphMany(ScheduleItem::class, 'subject');
    }

    public function assignedMidwives()
    {
        return $this->belongsToMany(User::class, 'mother_midwife_assignments', 'mother_id', 'midwife_id')
            ->wherePivotNull('unassigned_at');
    }

    public function smsMessages(): HasMany
    {
        return $this->hasMany(SmsMessage::class);
    }

    public function smsInboundMessages(): HasMany
    {
        return $this->hasMany(SmsInboundMessage::class);
    }
}
