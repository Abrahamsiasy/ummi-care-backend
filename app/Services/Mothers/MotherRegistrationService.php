<?php

namespace App\Services\Mothers;

use App\Enums\BloodGroup;
use App\Enums\ConsentType;
use App\Enums\PhoneType;
use App\Enums\RegistrationChannel;
use App\Enums\RoleName;
use App\Events\MotherRegistered;
use App\Exceptions\DomainException;
use App\Exceptions\DuplicateMotherFound;
use App\Models\Area;
use App\Models\Facility;
use App\Models\Language;
use App\Models\Mother;
use App\Models\User;
use App\Notifications\MinorWithoutGuardianNotification;
use App\Services\Access\ScopeResolver;
use App\Services\Settings;
use App\Support\BlindIndex;
use App\Support\Phone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MotherRegistrationService
{
    public function __construct(
        private ConsentService $consents,
        private DuplicateMotherFinder $duplicates,
        private MotherNumberGenerator $numbers,
        private MotherAssignmentService $assignments,
        private PregnancyService $pregnancies,
        private HealthRecordService $health,
        private ScopeResolver $scope,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function register(array $payload, User $by): Mother
    {
        $consents = $payload['consents'] ?? [];
        $storage = collect($consents)->first(fn ($row) => ($row['consent_type'] ?? null) === ConsentType::DataStorage->value
            || ($row['consent_type'] ?? null) === ConsentType::DataStorage);

        if (! $storage || ! filter_var($storage['granted'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            throw new DomainException(__('mothers.cannot_register_without_consent'));
        }

        if (empty($payload['pregnancy'])) {
            throw new DomainException(__('mothers.lmp_or_edd_required'));
        }

        $profile = $this->normaliseProfile($payload, $by);
        $this->assertClinicInScope($by, (int) $profile['facility_id']);

        $candidates = $this->duplicates->find($profile + $payload, $by);
        $confirm = (bool) ($payload['confirm_not_duplicate'] ?? false);
        if ($candidates->isNotEmpty() && ! $confirm) {
            throw new DuplicateMotherFound($candidates);
        }

        $primary = $this->resolvePrimaryMidwife($payload, $by);

        return DB::transaction(function () use ($payload, $by, $profile, $consents, $confirm, $candidates, $primary) {
            $mother = Mother::query()->create($profile + [
                'registration_channel' => $payload['registration_channel'] ?? RegistrationChannel::Dashboard,
                'registered_by' => $by->id,
                'status' => 'active',
                'blood_group' => $payload['blood_group'] ?? BloodGroup::Unknown,
                'no_known_allergies' => (bool) ($payload['no_known_allergies'] ?? false),
                'not_duplicate_confirmed_by' => $confirm && $candidates->isNotEmpty() ? $by->id : null,
            ]);

            foreach ($consents as $row) {
                $this->consents->record($mother, $row, $by);
            }

            if (! ($payload['offline'] ?? false)) {
                $this->numbers->assign($mother);
            }

            $this->assignments->assign($mother->fresh(), $primary, $by, true);

            foreach ($payload['extra_midwife_ids'] ?? [] as $extraId) {
                $extra = User::query()->findOrFail($extraId);
                if ($extra->id !== $primary->id) {
                    $this->assignments->assign($mother->fresh(), $extra, $by, false);
                }
            }

            if (! empty($payload['history']) && ($payload['history']['previous_pregnancies_count'] ?? '') !== '') {
                $this->health->saveHistory($mother->fresh(), $payload['history']);
            }

            foreach ($payload['conditions'] ?? [] as $condition) {
                $this->health->addCondition($mother->fresh(), $condition);
            }
            foreach ($payload['allergies'] ?? [] as $allergy) {
                $this->health->addAllergy($mother->fresh(), $allergy);
            }
            foreach ($payload['medications'] ?? [] as $medication) {
                $this->health->addMedication($mother->fresh(), $medication);
            }

            if (! empty($payload['history']) && array_key_exists('conditions', $payload) && array_key_exists('medications', $payload)) {
                $mother->update(['history_recorded_at' => now()]);
            }

            $pregnancyData = $payload['pregnancy'] ?? [];
            $this->pregnancies->create($mother->fresh(), $pregnancyData);

            if ($this->consents->isMinorWithoutGuardian($mother->fresh(), $consents)) {
                User::query()->role(RoleName::Supervisor->value)->get()
                    ->filter(fn (User $supervisor) => in_array($mother->facility_id, $this->scope->facilityIdsFor($supervisor) ?? [], true))
                    ->each(fn (User $supervisor) => $supervisor->notify(new MinorWithoutGuardianNotification($mother->fresh())));
            }

            event(new MotherRegistered($mother->id));

            return $mother->fresh(['consents', 'activePregnancy', 'primaryMidwife']);
        });
    }

    public function assignNumberOnSync(Mother $mother): string
    {
        return $this->numbers->assign($mother);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function normaliseProfile(array $payload, User $by): array
    {
        $first = trim((string) ($payload['first_name'] ?? ''));
        $last = trim((string) ($payload['last_name'] ?? ''));
        if ($first === '' || $last === '') {
            throw new DomainException(__('mothers.name_required'));
        }

        $dob = $payload['date_of_birth'] ?? null;
        $age = $payload['age_years_at_registration'] ?? null;
        if (! $dob && ! $age) {
            throw new DomainException(__('mothers.dob_or_age_required'));
        }

        $dobEstimated = false;
        if (! $dob && $age) {
            $year = (int) now()->year - (int) $age;
            $dob = sprintf('%04d-07-01', $year);
            $dobEstimated = true;
        }

        if ($dob && Carbon::parse($dob)->isFuture()) {
            throw new DomainException(__('mothers.dob_in_future'));
        }

        $phone = Phone::normalise($payload['phone'] ?? null);
        $phoneType = $payload['phone_type'] ?? ($phone ? PhoneType::Basic->value : PhoneType::None->value);
        if ($phone && empty($payload['phone_owner'])) {
            throw new DomainException(__('mothers.phone_owner_required'));
        }

        $language = Language::query()->where('code', $payload['preferred_language_code'] ?? 'en')->first();
        if (! $language) {
            throw new DomainException(__('mothers.language_required'));
        }

        $smsGranted = collect($payload['consents'] ?? [])->contains(
            fn ($row) => (($row['consent_type'] ?? null) === ConsentType::Sms->value || ($row['consent_type'] ?? null) === ConsentType::Sms)
                && filter_var($row['granted'] ?? false, FILTER_VALIDATE_BOOLEAN)
        );
        if ($smsGranted && ! $language->sms_enabled) {
            throw new DomainException(__('mothers.sms_language_required'));
        }

        $area = Area::query()->find($payload['area_id'] ?? 0);
        if (! $area || ! $area->is_active) {
            throw new DomainException(__('mothers.area_required'));
        }

        $facility = Facility::query()->find($payload['facility_id'] ?? 0);
        if (! $facility) {
            throw new DomainException(__('mothers.clinic_required'));
        }

        $registrationDate = $payload['registration_date'] ?? now()->toDateString();
        if (Carbon::parse($registrationDate)->isFuture()) {
            throw new DomainException(__('mothers.registration_in_future'));
        }

        $minAge = (int) Settings::get('mothers.min_age_years', 10);
        $maxAge = (int) Settings::get('mothers.max_age_years', 60);
        $years = Carbon::parse($dob)->age;
        if ($years < $minAge || $years > $maxAge) {
            throw new DomainException(__('mothers.age_out_of_range'));
        }

        return [
            'uuid' => $payload['uuid'] ?? null,
            'first_name' => $first,
            'middle_name' => $payload['middle_name'] ?? null,
            'last_name' => $last,
            'date_of_birth' => Carbon::parse($dob)->toDateString(),
            'age_years_at_registration' => $age,
            'dob_estimated' => $dobEstimated,
            'phone' => $phone,
            'phone_hash' => BlindIndex::hash($phone),
            'phone_type' => $phone ? $phoneType : PhoneType::None,
            'phone_owner' => $phone ? ($payload['phone_owner'] ?? null) : null,
            'alternate_contact_name' => $payload['alternate_contact_name'] ?? null,
            'alternate_contact_relationship' => $payload['alternate_contact_relationship'] ?? null,
            'alternate_contact_phone' => Phone::normalise($payload['alternate_contact_phone'] ?? null),
            'preferred_language_code' => $language->code,
            'can_read_sms' => (bool) ($payload['can_read_sms'] ?? true),
            'area_id' => $area->id,
            'village' => $payload['village'] ?? null,
            'home_directions' => $payload['home_directions'] ?? null,
            'home_latitude' => $payload['home_latitude'] ?? null,
            'home_longitude' => $payload['home_longitude'] ?? null,
            'marital_status' => $payload['marital_status'] ?? null,
            'education_level' => $payload['education_level'] ?? null,
            'household_size' => $payload['household_size'] ?? null,
            'facility_id' => $facility->id,
            'registration_date' => $registrationDate,
            'notes' => $payload['notes'] ?? null,
        ];
    }

    public function assertClinicInScope(User $by, int $facilityId): void
    {
        $ids = $this->scope->facilityIdsFor($by);
        if ($ids !== null && ! in_array($facilityId, $ids, true)) {
            throw new DomainException(__('mothers.clinic_out_of_scope'), 403);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolvePrimaryMidwife(array $payload, User $by): User
    {
        if ($by->hasRoleName(RoleName::Midwife) && empty($payload['primary_midwife_id'])) {
            return $by;
        }

        if (empty($payload['primary_midwife_id'])) {
            throw new DomainException(__('mothers.primary_midwife_required'));
        }

        return User::query()->findOrFail($payload['primary_midwife_id']);
    }
}
