<?php

namespace App\Services\Mothers;

use App\Enums\BabyStatus;
use App\Enums\BirthOutcome;
use App\Enums\ComplicationAppliesTo;
use App\Enums\MedicationStatus;
use App\Enums\PersonAppliesTo;
use App\Enums\RecordStatus;
use App\Enums\RoleName;
use App\Enums\Severity;
use App\Enums\VaccinationSource;
use App\Enums\VaccineAppliesTo;
use App\Events\SevereComplicationRecorded;
use App\Exceptions\DomainException;
use App\Models\Allergy;
use App\Models\AllergyType;
use App\Models\Baby;
use App\Models\Complication;
use App\Models\ComplicationType;
use App\Models\ConditionType;
use App\Models\HealthCondition;
use App\Models\Medication;
use App\Models\MedicationCatalog;
use App\Models\Mother;
use App\Models\ObstetricHistory;
use App\Models\User;
use App\Models\Vaccination;
use App\Models\Vaccine;
use App\Notifications\SevereComplicationNotification;
use App\Services\Access\ScopeResolver;
use App\Services\ScheduleService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class HealthRecordService
{
    public function __construct(
        private RiskAssessmentService $risk,
        private ScopeResolver $scope,
        private ScheduleService $schedules,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveHistory(Mother $mother, array $data): ObstetricHistory
    {
        $this->assertWritable($mother);
        $this->assertHistory($data, $mother);

        $history = ObstetricHistory::query()->updateOrCreate(
            ['mother_id' => $mother->id],
            [
                'uuid' => $data['uuid'] ?? $mother->obstetricHistory?->uuid,
                'previous_pregnancies_count' => $data['previous_pregnancies_count'],
                'previous_births_count' => $data['previous_births_count'],
                'living_children_count' => $data['living_children_count'],
                'miscarriages_count' => $data['miscarriages_count'] ?? 0,
                'stillbirths_count' => $data['stillbirths_count'] ?? 0,
                'neonatal_deaths_count' => $data['neonatal_deaths_count'] ?? 0,
                'caesarean_count' => $data['caesarean_count'] ?? 0,
                'assisted_deliveries_count' => $data['assisted_deliveries_count'] ?? 0,
                'preterm_births_count' => $data['preterm_births_count'] ?? 0,
                'low_birth_weight_count' => $data['low_birth_weight_count'] ?? 0,
                'had_heavy_bleeding_after_birth' => (bool) ($data['had_heavy_bleeding_after_birth'] ?? false),
                'had_preeclampsia' => (bool) ($data['had_preeclampsia'] ?? false),
                'last_delivery_date' => $data['last_delivery_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ],
        );

        $mother->update(['history_recorded_at' => now()]);
        if ($mother->activePregnancy) {
            $this->risk->assess($mother->activePregnancy);
        }

        return $history;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addCondition(Model $subject, array $data): HealthCondition
    {
        $this->assertSubjectWritable($subject, true);
        $type = ConditionType::query()->findOrFail($data['condition_type_id']);
        $this->assertApplies($type->applies_to, $subject);
        if ($type->code === 'other' && blank($data['other_name'] ?? null)) {
            throw new DomainException(__('mothers.other_name_required'));
        }
        if (! empty($data['diagnosed_date']) && Carbon::parse($data['diagnosed_date'])->isFuture()) {
            throw new DomainException(__('mothers.date_in_future'));
        }

        $duplicate = HealthCondition::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->id)
            ->where('condition_type_id', $type->id)
            ->where('status', RecordStatus::Active)
            ->when($type->code === 'other', fn ($q) => $q->where('other_name', $data['other_name'] ?? null))
            ->exists();

        if ($duplicate && $type->code !== 'other') {
            throw new DomainException(__('mothers.condition_already_active'));
        }

        $row = HealthCondition::query()->create([
            'uuid' => $data['uuid'] ?? null,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->id,
            'condition_type_id' => $type->id,
            'other_name' => $data['other_name'] ?? null,
            'status' => $data['status'] ?? RecordStatus::Active,
            'diagnosed_date' => $data['diagnosed_date'] ?? null,
            'source' => $data['source'] ?? 'self_reported',
            'on_treatment' => $data['on_treatment'] ?? null,
            'is_restricted' => (bool) $type->is_sensitive,
            'details' => $data['details'] ?? null,
            'resolved_date' => $data['resolved_date'] ?? null,
        ]);

        $this->reassessIfMother($subject);

        return $row;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addAllergy(Model $subject, array $data): Allergy
    {
        $this->assertSubjectWritable($subject);
        $type = AllergyType::query()->findOrFail($data['allergy_type_id']);
        if ($type->code === 'other' && blank($data['other_name'] ?? null)) {
            throw new DomainException(__('mothers.other_name_required'));
        }

        $row = Allergy::query()->create([
            'uuid' => $data['uuid'] ?? null,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->id,
            'allergy_type_id' => $type->id,
            'other_name' => $data['other_name'] ?? null,
            'reaction' => $data['reaction'] ?? null,
            'severity' => $data['severity'] ?? Severity::Unknown,
            'noted_date' => $data['noted_date'] ?? null,
            'is_active' => true,
        ]);

        if ($subject instanceof Mother || $subject instanceof Baby) {
            $subject->update(['no_known_allergies' => false]);
        }

        return $row;
    }

    public function resolveCondition(HealthCondition $condition): HealthCondition
    {
        $condition->update([
            'status' => RecordStatus::Resolved,
            'resolved_date' => now()->toDateString(),
        ]);

        $subject = $condition->subject;
        if ($subject) {
            $this->reassessIfMother($subject);
        }

        return $condition->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addMedication(Model $subject, array $data): Medication
    {
        $this->assertSubjectWritable($subject);

        if (empty($data['medication_catalog_id']) && blank($data['name_free_text'] ?? null)) {
            throw new DomainException(__('mothers.medication_name_required'));
        }

        if (Carbon::parse($data['start_date'])->isFuture()) {
            throw new DomainException(__('mothers.medication_start_in_future'));
        }

        if (! empty($data['end_date']) && Carbon::parse($data['end_date'])->lt(Carbon::parse($data['start_date']))) {
            throw new DomainException(__('mothers.medication_end_before_start'));
        }

        $catalog = ! empty($data['medication_catalog_id'])
            ? MedicationCatalog::query()->find($data['medication_catalog_id'])
            : null;

        return Medication::query()->create([
            'uuid' => $data['uuid'] ?? null,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->id,
            'medication_catalog_id' => $catalog?->id,
            'name_free_text' => $data['name_free_text'] ?? null,
            'reason' => $data['reason'] ?? null,
            'dose_amount' => $data['dose_amount'] ?? null,
            'dose_unit' => $data['dose_unit'] ?? null,
            'dose_text' => $data['dose_text'] ?? null,
            'frequency' => $data['frequency'],
            'route' => $data['route'] ?? 'oral',
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
            'status' => MedicationStatus::Active,
            'prescriber_type' => $data['prescriber_type'] ?? 'unknown',
            'prescriber_name' => $data['prescriber_name'] ?? null,
            'is_restricted' => (bool) $catalog?->is_sensitive,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function stopMedication(Medication $medication, string $reason): Medication
    {
        if (blank($reason)) {
            throw new DomainException(__('mothers.stop_reason_required'));
        }

        $medication->update([
            'status' => MedicationStatus::Stopped,
            'stopped_reason' => $reason,
            'end_date' => $medication->end_date ?? now()->toDateString(),
        ]);

        return $medication->fresh();
    }

    public function completeEndedMedications(): void
    {
        Medication::query()
            ->where('status', MedicationStatus::Active)
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', now()->toDateString())
            ->update(['status' => MedicationStatus::Completed]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addComplication(Model $subject, array $data): Complication
    {
        $this->assertSubjectWritable($subject);
        $type = ComplicationType::query()->findOrFail($data['complication_type_id']);
        if ($subject instanceof Mother && $type->applies_to === ComplicationAppliesTo::Baby) {
            throw new DomainException(__('mothers.complication_wrong_subject'));
        }
        if ($subject instanceof Baby && $type->applies_to !== ComplicationAppliesTo::Baby) {
            throw new DomainException(__('mothers.complication_wrong_subject'));
        }
        if (Carbon::parse($data['detected_date'])->isFuture()) {
            throw new DomainException(__('mothers.date_in_future'));
        }

        $row = Complication::query()->create([
            'uuid' => $data['uuid'] ?? null,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->id,
            'pregnancy_id' => $data['pregnancy_id'] ?? ($subject instanceof Mother ? $subject->activePregnancy?->id : null),
            'complication_type_id' => $type->id,
            'other_name' => $data['other_name'] ?? null,
            'detected_date' => $data['detected_date'],
            'severity' => $data['severity'] ?? $type->default_severity,
            'action_taken' => $data['action_taken'] ?? null,
            'status' => $data['status'] ?? RecordStatus::Active,
            'resolved_date' => $data['resolved_date'] ?? null,
            'outcome' => $data['outcome'] ?? null,
        ]);

        if ($row->severity === Severity::Severe && $subject instanceof Mother) {
            event(new SevereComplicationRecorded($row->id));
            User::query()->role(RoleName::Supervisor->value)->get()
                ->filter(fn (User $supervisor) => in_array($subject->facility_id, $this->scope->facilityIdsFor($supervisor) ?? [], true))
                ->each(fn (User $supervisor) => $supervisor->notify(new SevereComplicationNotification($subject)));
            if ($subject->activePregnancy) {
                $this->risk->assess($subject->activePregnancy);
            }
        }

        return $row;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addVaccination(Model $subject, array $data): Vaccination
    {
        $this->assertSubjectWritable($subject);
        $vaccine = Vaccine::query()->findOrFail($data['vaccine_id']);
        $subjectKind = $subject instanceof Mother ? VaccineAppliesTo::Mother : VaccineAppliesTo::Baby;
        if ($vaccine->applies_to !== $subjectKind) {
            throw new DomainException(__('mothers.vaccine_wrong_subject'));
        }

        $existing = Vaccination::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->id)
            ->where('vaccine_id', $vaccine->id)
            ->where('dose_number', $data['dose_number'])
            ->first();

        if ($existing) {
            throw new DomainException(__('mothers.dose_already_recorded', ['date' => $existing->given_date->toDateString()]));
        }

        if ((int) $data['dose_number'] < 1 || (int) $data['dose_number'] > (int) $vaccine->total_doses) {
            throw new DomainException(__('mothers.dose_out_of_range'));
        }
        if (Carbon::parse($data['given_date'])->isFuture()) {
            throw new DomainException(__('mothers.date_in_future'));
        }
        if ($subject instanceof Baby && Carbon::parse($data['given_date'])->lt($subject->birth_date)) {
            throw new DomainException(__('babies.vaccine_before_birth'));
        }

        if (($data['source'] ?? null) === VaccinationSource::GivenByProject->value
            || ($data['source'] ?? null) === VaccinationSource::GivenByProject) {
            if (empty($data['given_by_user_id']) || blank($data['batch_number'] ?? null)) {
                throw new DomainException(__('mothers.vaccine_project_fields'));
            }
        }

        $vaccination = Vaccination::query()->create([
            'uuid' => $data['uuid'] ?? null,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->id,
            'vaccine_id' => $vaccine->id,
            'dose_number' => $data['dose_number'],
            'given_date' => $data['given_date'],
            'source' => $data['source'],
            'given_at_facility_id' => $data['given_at_facility_id'] ?? null,
            'given_by_user_id' => $data['given_by_user_id'] ?? null,
            'batch_number' => $data['batch_number'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->schedules->completeForVaccination($vaccination);

        return $vaccination->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCondition(HealthCondition $condition, array $data): HealthCondition
    {
        $subject = $condition->subject;
        if ($subject) {
            $this->assertSubjectWritable($subject, true);
        }

        $condition->update([
            'other_name' => array_key_exists('other_name', $data) ? $data['other_name'] : $condition->other_name,
            'status' => $data['status'] ?? $condition->status,
            'diagnosed_date' => array_key_exists('diagnosed_date', $data) ? $data['diagnosed_date'] : $condition->diagnosed_date,
            'source' => $data['source'] ?? $condition->source,
            'on_treatment' => array_key_exists('on_treatment', $data) ? $data['on_treatment'] : $condition->on_treatment,
            'details' => array_key_exists('details', $data) ? $data['details'] : $condition->details,
            'resolved_date' => array_key_exists('resolved_date', $data) ? $data['resolved_date'] : $condition->resolved_date,
        ]);

        if ($subject) {
            $this->reassessIfMother($subject);
        }

        return $condition->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAllergy(Allergy $allergy, array $data): Allergy
    {
        $subject = $allergy->subject;
        if ($subject) {
            $this->assertSubjectWritable($subject);
        }

        $allergy->update([
            'other_name' => array_key_exists('other_name', $data) ? $data['other_name'] : $allergy->other_name,
            'reaction' => array_key_exists('reaction', $data) ? $data['reaction'] : $allergy->reaction,
            'severity' => $data['severity'] ?? $allergy->severity,
            'noted_date' => array_key_exists('noted_date', $data) ? $data['noted_date'] : $allergy->noted_date,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $allergy->is_active,
        ]);

        return $allergy->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMedication(Medication $medication, array $data): Medication
    {
        $subject = $medication->subject;
        if ($subject) {
            $this->assertSubjectWritable($subject);
        }

        $medication->update([
            'name_free_text' => array_key_exists('name_free_text', $data) ? $data['name_free_text'] : $medication->name_free_text,
            'reason' => array_key_exists('reason', $data) ? $data['reason'] : $medication->reason,
            'dose_amount' => array_key_exists('dose_amount', $data) ? $data['dose_amount'] : $medication->dose_amount,
            'dose_unit' => array_key_exists('dose_unit', $data) ? $data['dose_unit'] : $medication->dose_unit,
            'dose_text' => array_key_exists('dose_text', $data) ? $data['dose_text'] : $medication->dose_text,
            'frequency' => $data['frequency'] ?? $medication->frequency,
            'route' => $data['route'] ?? $medication->route,
            'start_date' => $data['start_date'] ?? $medication->start_date,
            'end_date' => array_key_exists('end_date', $data) ? $data['end_date'] : $medication->end_date,
            'status' => $data['status'] ?? $medication->status,
            'prescriber_type' => $data['prescriber_type'] ?? $medication->prescriber_type,
            'prescriber_name' => array_key_exists('prescriber_name', $data) ? $data['prescriber_name'] : $medication->prescriber_name,
            'notes' => array_key_exists('notes', $data) ? $data['notes'] : $medication->notes,
            'stopped_reason' => array_key_exists('stopped_reason', $data) ? $data['stopped_reason'] : $medication->stopped_reason,
        ]);

        return $medication->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateComplication(Complication $complication, array $data): Complication
    {
        $subject = $complication->subject;
        if ($subject) {
            $this->assertSubjectWritable($subject);
        }

        $complication->update([
            'other_name' => array_key_exists('other_name', $data) ? $data['other_name'] : $complication->other_name,
            'detected_date' => $data['detected_date'] ?? $complication->detected_date,
            'severity' => $data['severity'] ?? $complication->severity,
            'action_taken' => array_key_exists('action_taken', $data) ? $data['action_taken'] : $complication->action_taken,
            'status' => $data['status'] ?? $complication->status,
            'resolved_date' => array_key_exists('resolved_date', $data) ? $data['resolved_date'] : $complication->resolved_date,
            'outcome' => array_key_exists('outcome', $data) ? $data['outcome'] : $complication->outcome,
        ]);

        return $complication->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function assertHistory(array $data, Mother $mother): void
    {
        $pregnancies = (int) $data['previous_pregnancies_count'];
        $births = (int) $data['previous_births_count'];
        $miscarriages = (int) ($data['miscarriages_count'] ?? 0);

        if ($pregnancies === 0) {
            foreach (['previous_births_count', 'living_children_count', 'miscarriages_count', 'stillbirths_count', 'neonatal_deaths_count', 'caesarean_count', 'assisted_deliveries_count', 'preterm_births_count', 'low_birth_weight_count'] as $field) {
                if ((int) ($data[$field] ?? 0) !== 0) {
                    throw new DomainException(__('mothers.history_zero_required'));
                }
            }
        }

        foreach (['caesarean_count', 'assisted_deliveries_count', 'stillbirths_count', 'preterm_births_count', 'low_birth_weight_count'] as $field) {
            if ((int) ($data[$field] ?? 0) > $births) {
                throw new DomainException(__('mothers.history_exceeds_births'));
            }
        }

        if (! empty($data['last_delivery_date']) && $mother->activePregnancy?->lmp_date
            && Carbon::parse($data['last_delivery_date'])->gte($mother->activePregnancy->lmp_date)) {
            throw new DomainException(__('mothers.last_delivery_before_lmp'));
        }
    }

    public function historyWarning(array $data): ?string
    {
        $births = (int) ($data['previous_births_count'] ?? 0);
        $miscarriages = (int) ($data['miscarriages_count'] ?? 0);
        $pregnancies = (int) ($data['previous_pregnancies_count'] ?? 0);

        if ($births + $miscarriages > $pregnancies) {
            return __('mothers.history_twins_warning');
        }

        return null;
    }

    private function assertApplies(PersonAppliesTo $applies, Model $subject): void
    {
        $kind = $subject instanceof Mother ? PersonAppliesTo::Mother : PersonAppliesTo::Baby;
        if ($applies !== PersonAppliesTo::Both && $applies !== $kind) {
            throw new DomainException(__('mothers.condition_wrong_subject'));
        }
    }

    private function assertWritable(Mother $mother): void
    {
        if (! $mother->hasDataStorageConsent()) {
            throw new DomainException(__('mothers.no_health_consent'));
        }
        if ($mother->isReadOnly()) {
            throw new DomainException(__('mothers.record_read_only'));
        }
    }

    private function assertSubjectWritable(Model $subject, bool $allowStillbirthCondition = false): void
    {
        if ($subject instanceof Mother) {
            $this->assertWritable($subject);
        }
        if ($subject instanceof Baby) {
            if (! $subject->mother->hasDataStorageConsent()) {
                throw new DomainException(__('mothers.no_health_consent'));
            }
            if (! $allowStillbirthCondition && ($subject->birth_outcome === BirthOutcome::Stillbirth || $subject->status === BabyStatus::NotApplicable)) {
                throw new DomainException(__('babies.stillbirth_no_follow_up'));
            }
        }
    }

    private function reassessIfMother(Model $subject): void
    {
        if ($subject instanceof Mother && $subject->activePregnancy) {
            $this->risk->assess($subject->activePregnancy);
        }
    }
}
