<?php

namespace App\Services;

use App\Enums\BabyStatus;
use App\Enums\DangerSignAppliesTo;
use App\Enums\LabResultType;
use App\Enums\PersonAppliesTo;
use App\Enums\PregnancyStatus;
use App\Enums\RoleName;
use App\Enums\Urgency;
use App\Enums\VaccinationSource;
use App\Enums\VisitLocation;
use App\Enums\VisitType;
use App\Events\EmergencyDangerSign;
use App\Events\VisitRecorded;
use App\Exceptions\DomainException;
use App\Models\Baby;
use App\Models\DangerSign;
use App\Models\LabResult;
use App\Models\LabTestType;
use App\Models\Mother;
use App\Models\Pregnancy;
use App\Models\ScheduleItem;
use App\Models\User;
use App\Models\Visit;
use App\Notifications\RestrictedResultFollowUpNotification;
use App\Services\Access\ScopeResolver;
use App\Services\Babies\GrowthService;
use App\Services\Babies\IllnessService;
use App\Services\Mothers\HealthRecordService;
use App\Support\ScheduleVisit;
use App\Support\Today;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VisitService
{
    public const COUNSELLING_TOPICS = [
        'nutrition', 'danger_signs', 'birth_plan', 'breastfeeding',
        'family_planning', 'hiv_prevention', 'malaria_prevention', 'newborn_care',
    ];

    public const RECORDED_LATE_AFTER_DAYS = 3;

    public function __construct(
        private ScheduleService $schedules,
        private HealthRecordService $health,
        private GrowthService $growth,
        private IllnessService $illnesses,
        private ReferralService $referrals,
        private LicenceGate $licences,
        private ScopeResolver $scope,
        private FollowupService $followups,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function record(array $payload, User $by): Visit
    {
        if (! empty($payload['uuid'])) {
            $existing = Visit::query()->where('uuid', $payload['uuid'])->first();
            if ($existing) {
                return $existing;
            }
        }

        $this->licences->assertCanRecordVisit($by);

        return DB::transaction(function () use ($payload, $by): Visit {
            $context = $this->validateAndContext($payload, $by);
            $visit = $this->saveVisit($payload, $by, $context);
            $this->saveChildren($visit, $payload, $by, $context);
            $payload['skip_schedule_complete'] = $context['skipSchedule'] ?? false;
            $this->afterSave($visit, $payload, $by);

            return $visit->fresh($this->visitRelations());
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<Visit>
     */
    public function recordJointPostnatal(array $payload, User $by): array
    {
        $mother = Mother::query()->findOrFail($payload['mother_id']);
        $group = $payload['visit_group_uuid'] ?? (string) Str::uuid();
        $visits = [];

        return DB::transaction(function () use ($payload, $by, $mother, $group, &$visits): array {
            $motherPayload = $payload['mother'] ?? $payload;
            $motherPayload['mother_id'] = $mother->id;
            $motherPayload['visit_type'] = VisitType::PncMother->value;
            $motherPayload['visit_group_uuid'] = $group;
            $motherPayload['visit_date'] = $payload['visit_date'] ?? $motherPayload['visit_date'] ?? null;
            $motherPayload['location_type'] = $payload['location_type'] ?? $motherPayload['location_type'] ?? null;
            $motherPayload['facility_id'] = $payload['facility_id'] ?? $motherPayload['facility_id'] ?? null;
            $motherPayload['performed_by_user_id'] = $payload['performed_by_user_id'] ?? $motherPayload['performed_by_user_id'] ?? $by->id;
            $visits[] = $this->record($motherPayload, $by);

            foreach ($payload['babies'] ?? [] as $babyPayload) {
                $babyPayload['mother_id'] = $mother->id;
                $babyPayload['visit_type'] = VisitType::BabyCheckup->value;
                $babyPayload['visit_group_uuid'] = $group;
                $babyPayload['visit_date'] = $payload['visit_date'] ?? $babyPayload['visit_date'] ?? null;
                $babyPayload['location_type'] = $payload['location_type'] ?? $babyPayload['location_type'] ?? null;
                $babyPayload['facility_id'] = $payload['facility_id'] ?? $babyPayload['facility_id'] ?? null;
                $babyPayload['performed_by_user_id'] = $payload['performed_by_user_id'] ?? $babyPayload['performed_by_user_id'] ?? $by->id;
                $visits[] = $this->record($babyPayload, $by);
            }

            return $visits;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Visit $visit, array $payload, User $by): Visit
    {
        if (isset($payload['visit_type']) && $payload['visit_type'] !== $visit->visit_type->value) {
            throw new DomainException(__('visits.cannot_change_type'));
        }
        if (isset($payload['mother_id']) && (int) $payload['mother_id'] !== (int) $visit->mother_id) {
            throw new DomainException(__('visits.cannot_change_subject'));
        }
        if (isset($payload['baby_id']) && (int) $payload['baby_id'] !== (int) $visit->baby_id) {
            throw new DomainException(__('visits.cannot_change_subject'));
        }

        $locked = $this->isLocked($visit);
        if ($locked) {
            if (! $by->can('visits.amend_locked')) {
                throw new DomainException(__('visits.locked'), 403);
            }
            if (blank($payload['amendment_reason'] ?? null)) {
                throw new DomainException(__('visits.amendment_reason_required'));
            }
        } elseif (! $this->canEditWithinLock($visit, $by)) {
            throw new DomainException(__('visits.cannot_edit'), 403);
        }

        $payload['uuid'] = $visit->uuid;
        $payload['visit_type'] = $visit->visit_type->value;
        $payload['mother_id'] = $visit->mother_id;
        $payload['baby_id'] = $visit->baby_id;
        $payload['visit_date'] = $payload['visit_date'] ?? $visit->visit_date->toDateString();

        return DB::transaction(function () use ($visit, $payload, $by, $locked): Visit {
            $context = $this->validateAndContext($payload, $by, $visit);
            $visit->dangerSigns()->withTrashed()->get()->each->forceDelete();
            $visit->labResults()->withTrashed()->get()->each->forceDelete();
            $visit->ancDetail()->withTrashed()->get()->each(function ($detail): void {
                $detail->fetalObservations()->withTrashed()->get()->each->forceDelete();
                $detail->forceDelete();
            });
            $visit->pncDetail()->withTrashed()->get()->each->forceDelete();
            $visit->babyCheckupDetail()->withTrashed()->get()->each->forceDelete();

            $this->fillVisit($visit, $payload, $by, $context, false);
            if ($locked) {
                $visit->amended_at = now();
                $visit->amended_by = $by->id;
                $visit->amendment_reason = $payload['amendment_reason'];
            }
            $visit->save();
            $this->saveChildren($visit, $payload, $by, $context, false);

            return $visit->fresh($this->visitRelations());
        });
    }

    public function delete(Visit $visit, string $reason, User $by): void
    {
        if (blank($reason)) {
            throw new DomainException(__('visits.reason_required'));
        }

        $locked = $this->isLocked($visit);
        if ($locked) {
            if (! $by->can('visits.amend_locked')) {
                throw new DomainException(__('visits.locked'), 403);
            }
        } elseif ((int) $visit->recorded_by !== (int) $by->id && ! $by->hasRoleName(RoleName::SuperAdmin)) {
            throw new DomainException(__('visits.cannot_delete'), 403);
        }

        DB::transaction(function () use ($visit, $reason, $by): void {
            foreach ($visit->vaccinations as $vaccination) {
                $vaccination->delete();
            }
            $this->schedules->undoVisit($visit->id, $visit->schedule_item_id);
            $visit->update([
                'notes' => trim(($visit->notes ? $visit->notes."\n" : '').__('visits.deleted_reason', ['reason' => $reason])),
                'updated_by' => $by->id,
            ]);
            $visit->delete();
        });
    }

    public function markDuplicateReviewed(Visit $visit, User $by): Visit
    {
        if (! $by->hasRoleName(RoleName::Supervisor) && ! $by->can('visits.amend_locked')) {
            throw new DomainException(__('visits.duplicate_review_denied'), 403);
        }

        $visit->update([
            'duplicate_reviewed_by' => $by->id,
            'duplicate_reviewed_at' => now(),
        ]);

        return $visit->fresh();
    }

    public function isLocked(Visit $visit): bool
    {
        $hours = (int) Settings::get('visits.edit_lock_hours', 48);

        return $visit->created_at->lte(now()->subHours($hours));
    }

    /**
     * @return list<DangerSign>
     */
    public function dangerSignsFor(VisitType $type, Mother $mother, ?Baby $baby, string $visitDate): array
    {
        $stage = $this->dangerStage($type, $mother, $baby, $visitDate);

        return DangerSign::query()->active()->where('applies_to', $stage)->orderBy('sort_order')->orderBy('id')->get()->all();
    }

    public function sickMotherUsesAnc(Mother $mother, string $visitDate): bool
    {
        return $this->pregnancyActiveOn($mother, $visitDate) !== null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function validateAndContext(array $payload, User $by, ?Visit $existing = null): array
    {
        $type = VisitType::from($payload['visit_type']);
        $mother = Mother::query()->findOrFail($payload['mother_id']);
        if (! $mother->hasDataStorageConsent() || $mother->isReadOnly()) {
            throw new DomainException(__('mothers.no_health_consent'));
        }
        if (! $mother->isVisibleTo($by) && ! $by->hasRoleName(RoleName::SuperAdmin)) {
            throw new DomainException(__('visits.mother_not_visible'), 403);
        }

        $baby = null;
        if (in_array($type, [VisitType::BabyCheckup, VisitType::SickBaby], true)) {
            $baby = Baby::query()->findOrFail($payload['baby_id']);
            if ((int) $baby->mother_id !== (int) $mother->id) {
                throw new DomainException(__('visits.baby_wrong_mother'));
            }
            if ($baby->status !== BabyStatus::Alive || ! $baby->isLiveBirth()) {
                throw new DomainException(__('visits.baby_not_alive'));
            }
        }

        $visitDate = Today::parse($payload['visit_date']);
        if ($visitDate->gt(Today::date())) {
            throw new DomainException(__('visits.date_in_future'));
        }
        if ($visitDate->lt(Today::parse($mother->registration_date))) {
            throw new DomainException(__('visits.date_before_registration'));
        }
        if ($baby && $visitDate->lt(Today::parse($baby->birth_date))) {
            throw new DomainException(__('visits.date_before_birth'));
        }

        $pregnancy = $this->resolvePregnancy($type, $mother, $payload, $visitDate->toDateString());
        if ($type === VisitType::Anc) {
            if (! $pregnancy || $pregnancy->status !== PregnancyStatus::Active) {
                throw new DomainException(__('visits.anc_needs_active_pregnancy'));
            }
            $deliveryDate = $pregnancy->delivery?->delivery_date;
            if ($deliveryDate && $visitDate->gt(Today::parse($deliveryDate))) {
                throw new DomainException(__('visits.anc_after_delivery'));
            }
        }
        if ($type === VisitType::PncMother && (! $pregnancy || $pregnancy->status !== PregnancyStatus::Delivered)) {
            throw new DomainException(__('visits.pnc_needs_delivered'));
        }

        $location = VisitLocation::from($payload['location_type']);
        if (in_array($location, [VisitLocation::Facility, VisitLocation::Outreach], true) && empty($payload['facility_id'])) {
            throw new DomainException(__('visits.facility_required'));
        }
        if (empty($payload['performed_by_user_id']) && blank($payload['performed_by_name'] ?? null)) {
            throw new DomainException(__('visits.performer_required'));
        }

        $this->assertVitals($type, $payload, $mother, $visitDate->toDateString());
        $this->assertFetalObservations($type, $payload, $pregnancy);
        $this->assertDangerSigns($type, $payload, $mother, $baby, $visitDate->toDateString());
        $this->assertReferralSkip($payload);

        if (in_array($type, [VisitType::BabyCheckup, VisitType::SickBaby], true) && empty($payload['baby_checkup']['feeding_type'] ?? $payload['feeding_type'] ?? null)) {
            throw new DomainException(__('visits.feeding_type_required'));
        }

        $scheduleItemId = $payload['schedule_item_id'] ?? null;
        if ($scheduleItemId) {
            $item = ScheduleItem::query()->find($scheduleItemId);
            $subjectType = $baby ? 'baby' : 'mother';
            $subjectId = $baby?->id ?? $mother->id;
            if (! $item || $item->subject_type !== $subjectType || (int) $item->subject_id !== (int) $subjectId) {
                throw new DomainException(__('schedule.visit_item_mismatch'));
            }
            if (! $item->isOpen() && ! $existing) {
                $scheduleItemId = null;
                $skipSchedule = true;
            } elseif (! $item->isOpen() && $existing && (int) $existing->schedule_item_id !== (int) $item->id) {
                throw new DomainException(__('schedule.visit_item_mismatch'));
            }
        }

        $skipSchedule = $skipSchedule ?? false;

        return compact('type', 'mother', 'baby', 'pregnancy', 'visitDate', 'location', 'scheduleItemId', 'skipSchedule');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $context
     */
    private function saveVisit(array $payload, User $by, array $context): Visit
    {
        $visit = new Visit;
        $this->fillVisit($visit, $payload, $by, $context, true);
        $visit->save();

        return $visit;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $context
     */
    private function fillVisit(Visit $visit, array $payload, User $by, array $context, bool $creating): void
    {
        /** @var VisitType $type */
        $type = $context['type'];
        /** @var Mother $mother */
        $mother = $context['mother'];
        /** @var Baby|null $baby */
        $baby = $context['baby'];
        /** @var Pregnancy|null $pregnancy */
        $pregnancy = $context['pregnancy'];
        $visitDate = $context['visitDate'];

        $duplicate = Visit::query()
            ->where('subject_type', $baby ? 'baby' : 'mother')
            ->where('subject_id', $baby?->id ?? $mother->id)
            ->whereDate('visit_date', $visitDate->toDateString())
            ->when($visit->id, fn ($q) => $q->where('id', '!=', $visit->id))
            ->exists();

        $notes = $payload['notes'] ?? null;
        if (! empty($payload['referral_skip_reason'])) {
            $notes = trim(($notes ? $notes."\n" : '').'Referral not made: '.$payload['referral_skip_reason']);
        }

        $visit->fill([
            'uuid' => $payload['uuid'] ?? $visit->uuid ?? (string) Str::uuid(),
            'visit_type' => $type,
            'subject_type' => $baby ? 'baby' : 'mother',
            'subject_id' => $baby?->id ?? $mother->id,
            'mother_id' => $mother->id,
            'baby_id' => $baby?->id,
            'pregnancy_id' => $pregnancy?->id,
            'schedule_item_id' => $context['scheduleItemId'],
            'visit_group_uuid' => $payload['visit_group_uuid'] ?? $visit->visit_group_uuid,
            'visit_date' => $visitDate->toDateString(),
            'visit_time' => $payload['visit_time'] ?? null,
            'location_type' => $context['location'],
            'facility_id' => $payload['facility_id'] ?? null,
            'performed_by_user_id' => $payload['performed_by_user_id'] ?? null,
            'performed_by_name' => $payload['performed_by_name'] ?? null,
            'recorded_by' => $creating ? $by->id : $visit->recorded_by,
            'client_recorded_at' => $payload['client_recorded_at'] ?? null,
            'device_id' => $payload['device_id'] ?? $visit->device_id,
            'gestation_weeks' => $this->gestationWeeks($type, $pregnancy, $visitDate->toDateString()),
            'days_since_delivery' => $this->daysSinceDelivery($type, $pregnancy, $visitDate->toDateString()),
            'baby_age_days' => $baby ? (int) $baby->birth_date->diffInDays($visitDate->toDateString()) : null,
            'has_danger_signs' => collect($payload['danger_signs'] ?? [])->contains(fn ($row) => filter_var($row['present'] ?? false, FILTER_VALIDATE_BOOLEAN)),
            'has_alerts' => $this->hasAlerts($type, $payload, $baby, $visitDate->toDateString(), $mother),
            'advice_given' => $payload['advice_given'] ?? null,
            'counselling_topics' => $payload['counselling_topics'] ?? null,
            'next_visit_date' => filled($payload['next_visit_date'] ?? null) ? $payload['next_visit_date'] : null,
            'recorded_late' => $visitDate->diffInDays(Today::date()) > self::RECORDED_LATE_AFTER_DAYS,
            'is_possible_duplicate' => $duplicate,
            'notes' => $notes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $context
     */
    private function saveChildren(Visit $visit, array $payload, User $by, array $context, bool $creating = true): void
    {
        /** @var VisitType $type */
        $type = $context['type'];
        $mother = $context['mother'];
        $baby = $context['baby'];
        $visitDate = $context['visitDate']->toDateString();

        if ($this->usesAncDetails($type, $mother, $visitDate)) {
            $anc = $visit->ancDetail()->create(array_merge(['uuid' => $payload['anc']['uuid'] ?? null], $this->ancFields($payload)));
            foreach ($payload['fetal_observations'] ?? [] as $row) {
                $anc->fetalObservations()->create([
                    'uuid' => $row['uuid'] ?? null,
                    'fetus_number' => $row['fetus_number'],
                    'heart_rate_bpm' => $row['heart_rate_bpm'] ?? null,
                    'presentation' => $row['presentation'] ?? null,
                    'movement_felt' => $row['movement_felt'] ?? null,
                ]);
            }
        }

        if ($this->usesPncDetails($type, $mother, $visitDate)) {
            $visit->pncDetail()->create(array_merge(['uuid' => $payload['pnc']['uuid'] ?? null], $this->pncFields($payload, $type)));
        }

        if (in_array($type, [VisitType::BabyCheckup, VisitType::SickBaby], true)) {
            $details = $payload['baby_checkup'] ?? $payload;
            $visit->babyCheckupDetail()->create([
                'uuid' => $details['uuid'] ?? null,
                'temperature_c' => $details['temperature_c'] ?? null,
                'respiratory_rate' => $details['respiratory_rate'] ?? null,
                'heart_rate_bpm' => $details['heart_rate_bpm'] ?? null,
                'feeding_type' => $details['feeding_type'],
                'feeding_problems' => $details['feeding_problems'] ?? null,
                'umbilical_cord' => $details['umbilical_cord'] ?? null,
                'jaundice' => $details['jaundice'] ?? null,
                'skin_problems' => $details['skin_problems'] ?? null,
                'development_notes' => $details['development_notes'] ?? null,
            ]);
            $baby->update(['current_feeding_type' => $details['feeding_type']]);

            $growth = $payload['growth'] ?? [];
            if (collect(['weight_kg', 'length_cm', 'head_circumference_cm', 'muac_cm'])->contains(fn ($f) => isset($growth[$f]) && $growth[$f] !== '' && $growth[$f] !== null)) {
                $measurement = $this->growth->record($baby, array_merge($growth, [
                    'measured_on' => $visitDate,
                    'source' => 'project_visit',
                    'measured_by' => $visit->performed_by_user_id ?? $by->id,
                ]));
                $measurement->update(['visit_id' => $visit->id]);
            }
        }

        foreach ($payload['danger_signs'] ?? [] as $row) {
            $visit->dangerSigns()->create([
                'uuid' => $row['uuid'] ?? null,
                'danger_sign_id' => $row['danger_sign_id'],
                'present' => filter_var($row['present'], FILTER_VALIDATE_BOOLEAN),
                'notes' => $row['notes'] ?? null,
            ]);
        }

        foreach ($payload['lab_results'] ?? [] as $row) {
            if (empty($row['lab_test_type_id'])) {
                continue;
            }
            $this->saveLab($visit, $row, $mother, $baby);
        }

        if ($creating) {
            foreach ($payload['vaccinations'] ?? [] as $row) {
                if (empty($row['vaccine_id'])) {
                    continue;
                }
                if (blank($row['batch_number'] ?? null)) {
                    throw new DomainException(__('visits.batch_required'));
                }
                $subject = $baby ?? $mother;
                $vaccination = $this->health->addVaccination($subject, array_merge($row, [
                    'given_date' => $row['given_date'] ?? $visitDate,
                    'source' => VaccinationSource::GivenByProject->value,
                    'given_by_user_id' => $visit->performed_by_user_id ?? $by->id,
                    'given_at_facility_id' => $visit->facility_id,
                ]));
                $vaccination->update(['visit_id' => $visit->id]);
            }

            foreach ($payload['medications'] ?? [] as $row) {
                if (empty($row['medication_catalog_id']) && blank($row['name_free_text'] ?? null)) {
                    continue;
                }
                $medication = $this->health->addMedication($baby ?? $mother, array_merge($row, [
                    'start_date' => $row['start_date'] ?? $visitDate,
                    'prescriber_type' => 'project_staff',
                    'frequency' => $row['frequency'] ?? 'once_daily',
                ]));
                $medication->update(['source_visit_id' => $visit->id]);
            }

            foreach ($payload['complications'] ?? [] as $row) {
                if (empty($row['complication_type_id'])) {
                    continue;
                }
                $complication = $this->health->addComplication($baby ?? $mother, array_merge($row, [
                    'detected_date' => $row['detected_date'] ?? $visitDate,
                    'pregnancy_id' => $visit->pregnancy_id,
                ]));
                $complication->update([
                    'visit_id' => $visit->id,
                    'referral_id' => $row['referral_id'] ?? null,
                ]);
            }

            foreach ($payload['illnesses'] ?? [] as $row) {
                if (empty($row['illness_type_id'])) {
                    continue;
                }
                if (! $baby) {
                    throw new DomainException(__('visits.illness_baby_only'));
                }
                $illness = $this->illnesses->record($baby, array_merge($row, [
                    'onset_date' => $row['onset_date'] ?? $visitDate,
                ]), $by);
                $illness->update([
                    'visit_id' => $visit->id,
                    'referral_id' => $row['referral_id'] ?? null,
                ]);
            }

            if (! empty($payload['referral'])) {
                $this->referrals->create($mother, array_merge($payload['referral'], [
                    'visit_id' => $visit->id,
                    'from_facility_id' => $visit->location_type === VisitLocation::Home ? null : $visit->facility_id,
                    'referred_at' => $payload['referral']['referred_at'] ?? now(),
                ]), $by, $baby);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function afterSave(Visit $visit, array $payload, User $by): void
    {
        $completed = null;
        if (empty($payload['skip_schedule_complete'])) {
            $completed = $this->schedules->completeForVisit(new ScheduleVisit(
                $visit->subject_type,
                (int) $visit->subject_id,
                $visit->visit_type->value,
                Today::parse($visit->visit_date),
                $visit->schedule_item_id,
                $visit->id,
            ));
        }

        if ($completed) {
            $completed->update(['completed_visit_id' => $visit->id]);
            $visit->update(['schedule_item_id' => $completed->id]);
            $this->followups->resolveForItem($completed, 'completed');
        }

        $next = ScheduleItem::query()
            ->where('subject_type', $visit->subject_type)
            ->where('subject_id', $visit->subject_id)
            ->open()
            ->orderBy('due_date')
            ->first();

        $requestedNext = $payload['next_visit_date'] ?? null;
        if (filled($requestedNext) && $next && Today::parse($requestedNext)->toDateString() !== $next->due_date->toDateString()) {
            $this->schedules->reschedule($next, Today::parse($requestedNext)->toDateString(), __('visits.next_visit_reason'), $by);
            $next = $next->fresh();
        }

        if (! $visit->next_visit_date && $next) {
            $visit->update(['next_visit_date' => $next->due_date]);
        }

        event(new VisitRecorded($visit->id));

        $emergency = $visit->dangerSigns()->where('present', true)->whereHas('dangerSign', fn ($q) => $q->where('urgency', Urgency::Emergency))->exists();
        if ($emergency) {
            event(new EmergencyDangerSign($visit->id));
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function saveLab(Visit $visit, array $row, Mother $mother, ?Baby $baby): void
    {
        $type = LabTestType::query()->findOrFail($row['lab_test_type_id']);
        $subject = $baby ?? $mother;
        $kind = $baby ? PersonAppliesTo::Baby : PersonAppliesTo::Mother;
        if ($type->applies_to !== PersonAppliesTo::Both && $type->applies_to !== $kind) {
            throw new DomainException(__('visits.lab_wrong_subject'));
        }
        if (Today::parse($row['test_date'] ?? $visit->visit_date)->gt(Today::date())) {
            throw new DomainException(__('visits.date_in_future'));
        }

        $restricted = (bool) $type->is_sensitive;
        $numeric = null;
        $value = null;
        if ($type->result_type === LabResultType::Numeric && ! $restricted) {
            if (! isset($row['result_numeric']) || $row['result_numeric'] === '') {
                throw new DomainException(__('visits.lab_numeric_required'));
            }
            $numeric = $row['result_numeric'];
        } else {
            $value = $row['result_value'] ?? null;
            if (blank($value)) {
                throw new DomainException(__('visits.lab_value_required'));
            }
            if ($type->result_type === LabResultType::Select && ! in_array($value, $type->options ?? [], true)) {
                throw new DomainException(__('visits.lab_select_invalid'));
            }
            if ($type->result_type === LabResultType::PositiveNegative && ! in_array($value, ['positive', 'negative', 'indeterminate'], true)) {
                throw new DomainException(__('visits.lab_pn_invalid'));
            }
        }

        LabResult::query()->create([
            'uuid' => $row['uuid'] ?? null,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->id,
            'visit_id' => $visit->id,
            'lab_test_type_id' => $type->id,
            'test_date' => $row['test_date'] ?? $visit->visit_date,
            'result_numeric' => $numeric,
            'result_value' => $value,
            'performed_at' => $row['performed_at'] ?? 'point_of_care',
            'is_restricted' => $restricted,
            'notes' => $row['notes'] ?? null,
        ]);

        if ($restricted && $value === 'positive') {
            User::query()->role(RoleName::Supervisor->value)->get()
                ->filter(fn (User $supervisor) => in_array($mother->facility_id, $this->scope->facilityIdsFor($supervisor) ?? [], true))
                ->each(fn (User $supervisor) => $supervisor->notify(new RestrictedResultFollowUpNotification($mother)));
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertVitals(VisitType $type, array $payload, Mother $mother, string $visitDate): void
    {
        $source = $this->usesAncDetails($type, $mother, $visitDate)
            ? ($payload['anc'] ?? $payload)
            : ($this->usesPncDetails($type, $mother, $visitDate) ? ($payload['pnc'] ?? $payload) : ($payload['baby_checkup'] ?? $payload));

        $sys = $source['bp_systolic'] ?? null;
        $dia = $source['bp_diastolic'] ?? null;
        if (($sys === null || $sys === '') xor ($dia === null || $dia === '')) {
            throw new DomainException(__('visits.bp_both_or_neither'));
        }
        if ($sys !== null && $sys !== '') {
            $this->assertRange($sys, 60, 260, __('visits.bp_systolic_range'));
            $this->assertRange($dia, 30, 160, __('visits.bp_diastolic_range'));
            if ((int) $dia >= (int) $sys) {
                throw new DomainException(__('visits.bp_diastolic_lower'));
            }
        }
        if (isset($source['pulse_bpm']) && $source['pulse_bpm'] !== '') {
            $this->assertRange($source['pulse_bpm'], 30, 220, __('visits.pulse_range'));
        }
        if (isset($source['temperature_c']) && $source['temperature_c'] !== '') {
            if (in_array($type, [VisitType::BabyCheckup, VisitType::SickBaby], true)) {
                $this->assertRange($source['temperature_c'], 30.0, 43.0, __('visits.baby_temp_range'));
            } else {
                $this->assertRange($source['temperature_c'], 34.0, 43.0, __('visits.mother_temp_range'));
            }
        }
        if ($this->usesAncDetails($type, $mother, $visitDate)) {
            foreach (['weight_kg' => [25, 200], 'height_cm' => [120, 210], 'muac_cm' => [15, 50], 'fundal_height_cm' => [5, 50]] as $field => [$min, $max]) {
                if (isset($source[$field]) && $source[$field] !== '') {
                    $this->assertRange($source[$field], $min, $max, __('visits.range_invalid', ['field' => $field]));
                }
            }
        }
        if (in_array($type, [VisitType::BabyCheckup, VisitType::SickBaby], true)) {
            if (isset($source['respiratory_rate']) && $source['respiratory_rate'] !== '') {
                $this->assertRange($source['respiratory_rate'], 10, 120, __('visits.resp_range'));
            }
            if (isset($source['heart_rate_bpm']) && $source['heart_rate_bpm'] !== '') {
                $this->assertRange($source['heart_rate_bpm'], 50, 250, __('visits.baby_hr_range'));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertFetalObservations(VisitType $type, array $payload, ?Pregnancy $pregnancy): void
    {
        if ($type !== VisitType::Anc) {
            return;
        }
        $rows = $payload['fetal_observations'] ?? [];
        $count = (int) ($pregnancy?->fetuses_count ?? 1);
        if (count($rows) > $count) {
            throw new DomainException(__('visits.too_many_fetuses'));
        }
        $numbers = [];
        foreach ($rows as $row) {
            $n = (int) ($row['fetus_number'] ?? 0);
            if ($n < 1 || $n > $count || in_array($n, $numbers, true)) {
                throw new DomainException(__('visits.fetus_number_invalid'));
            }
            $numbers[] = $n;
            if (isset($row['heart_rate_bpm']) && $row['heart_rate_bpm'] !== '') {
                $this->assertRange($row['heart_rate_bpm'], 60, 220, __('visits.fetal_hr_range'));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertDangerSigns(VisitType $type, array $payload, Mother $mother, ?Baby $baby, string $visitDate): void
    {
        $expected = collect($this->dangerSignsFor($type, $mother, $baby, $visitDate))->pluck('id')->sort()->values();
        $given = collect($payload['danger_signs'] ?? [])->pluck('danger_sign_id')->map(fn ($id) => (int) $id)->sort()->values();
        if ($expected->isNotEmpty() && $expected->all() !== $given->all()) {
            throw new DomainException(__('visits.danger_signs_incomplete'));
        }
        foreach ($payload['danger_signs'] ?? [] as $row) {
            if (! array_key_exists('present', $row) || $row['present'] === '' || $row['present'] === null) {
                throw new DomainException(__('visits.danger_signs_incomplete'));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertReferralSkip(array $payload): void
    {
        $needsReferral = false;
        foreach ($payload['danger_signs'] ?? [] as $row) {
            if (! filter_var($row['present'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }
            $sign = DangerSign::query()->find($row['danger_sign_id']);
            if ($sign?->suggests_referral) {
                $needsReferral = true;
            }
        }
        if ($needsReferral && empty($payload['referral']) && blank($payload['referral_skip_reason'] ?? null)) {
            throw new DomainException(__('visits.referral_or_skip_required'));
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hasAlerts(VisitType $type, array $payload, ?Baby $baby, string $visitDate, Mother $mother): bool
    {
        $anc = $payload['anc'] ?? $payload;
        $pnc = $payload['pnc'] ?? $payload;
        $babyDetails = $payload['baby_checkup'] ?? $payload;
        $sysHigh = Settings::get('alerts.bp_systolic_high');
        $diaHigh = Settings::get('alerts.bp_diastolic_high');
        $bp = $this->usesAncDetails($type, $mother, $visitDate) ? $anc : $pnc;
        if ($sysHigh !== null && isset($bp['bp_systolic']) && $bp['bp_systolic'] !== '' && (int) $bp['bp_systolic'] >= (int) $sysHigh) {
            return true;
        }
        if ($diaHigh !== null && isset($bp['bp_diastolic']) && $bp['bp_diastolic'] !== '' && (int) $bp['bp_diastolic'] >= (int) $diaHigh) {
            return true;
        }

        // TODO TC-37: mother temperature, pulse and fetal heart rate thresholds stay null until confirmed.
        $tempHigh = Settings::get('alerts.temperature_high');
        $tempLow = Settings::get('alerts.temperature_low');
        $pulseHigh = Settings::get('alerts.pulse_high');
        if ($tempHigh !== null && isset($bp['temperature_c']) && (float) $bp['temperature_c'] >= (float) $tempHigh) {
            return true;
        }
        if ($tempLow !== null && isset($bp['temperature_c']) && (float) $bp['temperature_c'] < (float) $tempLow) {
            return true;
        }
        if ($pulseHigh !== null && isset($bp['pulse_bpm']) && (int) $bp['pulse_bpm'] >= (int) $pulseHigh) {
            return true;
        }
        foreach ($payload['fetal_observations'] ?? [] as $row) {
            $low = Settings::get('alerts.fetal_hr_low');
            $high = Settings::get('alerts.fetal_hr_high');
            if (! isset($row['heart_rate_bpm']) || $row['heart_rate_bpm'] === '') {
                continue;
            }
            if ($low !== null && (int) $row['heart_rate_bpm'] < (int) $low) {
                return true;
            }
            if ($high !== null && (int) $row['heart_rate_bpm'] > (int) $high) {
                return true;
            }
        }

        if ($baby && in_array($type, [VisitType::BabyCheckup, VisitType::SickBaby], true)) {
            $temp = $babyDetails['temperature_c'] ?? null;
            $highBaby = Settings::get('alerts.baby_temperature_high');
            $lowBaby = Settings::get('alerts.baby_temperature_low');
            if ($temp !== null && $temp !== '') {
                if ($highBaby !== null && (float) $temp >= (float) $highBaby) {
                    return true;
                }
                if ($lowBaby !== null && (float) $temp < (float) $lowBaby) {
                    return true;
                }
            }
            $rateHigh = Settings::get('alerts.baby_respiratory_rate_high');
            $ageDays = (int) $baby->birth_date->diffInDays($visitDate);
            if ($rateHigh !== null && $ageDays < 60 && isset($babyDetails['respiratory_rate']) && (int) $babyDetails['respiratory_rate'] >= (int) $rateHigh) {
                return true;
            }
        }

        return false;
    }

    private function dangerStage(VisitType $type, Mother $mother, ?Baby $baby, string $visitDate): DangerSignAppliesTo
    {
        if ($baby) {
            $age = (int) $baby->birth_date->diffInDays($visitDate);

            return $age < 28 ? DangerSignAppliesTo::Newborn : DangerSignAppliesTo::Child;
        }
        if ($type === VisitType::PncMother) {
            return DangerSignAppliesTo::PostnatalMother;
        }
        if ($type === VisitType::SickMother) {
            return $this->sickMotherUsesAnc($mother, $visitDate)
                ? DangerSignAppliesTo::Pregnancy
                : DangerSignAppliesTo::PostnatalMother;
        }

        return DangerSignAppliesTo::Pregnancy;
    }

    private function usesAncDetails(VisitType $type, Mother $mother, string $visitDate): bool
    {
        return $type === VisitType::Anc || ($type === VisitType::SickMother && $this->sickMotherUsesAnc($mother, $visitDate));
    }

    private function usesPncDetails(VisitType $type, Mother $mother, string $visitDate): bool
    {
        return $type === VisitType::PncMother || ($type === VisitType::SickMother && ! $this->sickMotherUsesAnc($mother, $visitDate));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolvePregnancy(VisitType $type, Mother $mother, array $payload, string $visitDate): ?Pregnancy
    {
        if (! empty($payload['pregnancy_id'])) {
            return Pregnancy::query()->with('delivery')->find($payload['pregnancy_id']);
        }
        if ($type === VisitType::Anc) {
            return $mother->activePregnancy()->with('delivery')->first();
        }
        if ($type === VisitType::PncMother) {
            return $mother->pregnancies()->with('delivery')->where('status', PregnancyStatus::Delivered)->latest('id')->first();
        }
        if ($type === VisitType::SickMother) {
            return $this->pregnancyActiveOn($mother, $visitDate)
                ?? $mother->pregnancies()->with('delivery')->latest('id')->first();
        }

        return $mother->pregnancies()->latest('id')->first();
    }

    private function pregnancyActiveOn(Mother $mother, string $visitDate): ?Pregnancy
    {
        $date = Today::parse($visitDate);
        foreach ($mother->pregnancies()->with('delivery')->latest('id')->get() as $pregnancy) {
            if ($pregnancy->status === PregnancyStatus::Active) {
                return $pregnancy;
            }
            $ended = $pregnancy->delivery?->delivery_date ?? $pregnancy->outcome_date;
            if ($ended && $date->lt(Today::parse($ended))) {
                return $pregnancy;
            }
        }

        return null;
    }

    private function gestationWeeks(VisitType $type, ?Pregnancy $pregnancy, string $visitDate): ?int
    {
        if ($type !== VisitType::Anc || ! $pregnancy?->edd_date) {
            return null;
        }
        $start = Today::parse($pregnancy->edd_date)->subDays(280);
        $days = max(0, (int) $start->diffInDays(Today::parse($visitDate), false));

        return intdiv($days, 7);
    }

    private function daysSinceDelivery(VisitType $type, ?Pregnancy $pregnancy, string $visitDate): ?int
    {
        if ($type !== VisitType::PncMother) {
            return null;
        }
        $delivery = $pregnancy?->delivery?->delivery_date;
        if (! $delivery) {
            return null;
        }

        return (int) Today::parse($delivery)->diffInDays(Today::parse($visitDate), false);
    }

    private function defaultNextVisitDate(string $subjectType, int $subjectId): ?string
    {
        return ScheduleItem::query()
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->open()
            ->orderBy('due_date')
            ->value('due_date');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function ancFields(array $payload): array
    {
        $src = $payload['anc'] ?? $payload;

        return [
            'bp_systolic' => $src['bp_systolic'] ?? null,
            'bp_diastolic' => $src['bp_diastolic'] ?? null,
            'pulse_bpm' => $src['pulse_bpm'] ?? null,
            'temperature_c' => $src['temperature_c'] ?? null,
            'weight_kg' => $src['weight_kg'] ?? null,
            'height_cm' => $src['height_cm'] ?? null,
            'muac_cm' => $src['muac_cm'] ?? null,
            'fundal_height_cm' => $src['fundal_height_cm'] ?? null,
            'oedema' => $src['oedema'] ?? null,
            'pallor' => $src['pallor'] ?? null,
            'birth_plan_discussed' => $src['birth_plan_discussed'] ?? null,
            'uses_bed_net' => $src['uses_bed_net'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function pncFields(array $payload, VisitType $type): array
    {
        $src = $payload['pnc'] ?? $payload;
        $fields = [
            'bp_systolic' => $src['bp_systolic'] ?? null,
            'bp_diastolic' => $src['bp_diastolic'] ?? null,
            'pulse_bpm' => $src['pulse_bpm'] ?? null,
            'temperature_c' => $src['temperature_c'] ?? null,
        ];
        if ($type === VisitType::SickMother) {
            return $fields;
        }

        return array_merge($fields, [
            'bleeding' => $src['bleeding'] ?? null,
            'wound_status' => $src['wound_status'] ?? null,
            'breast_condition' => $src['breast_condition'] ?? null,
            'breastfeeding' => $src['breastfeeding'] ?? null,
            'mood_concern' => $src['mood_concern'] ?? null,
            'mood_notes' => $src['mood_notes'] ?? null,
            'family_planning_counselled' => $src['family_planning_counselled'] ?? null,
            'family_planning_method' => $src['family_planning_method'] ?? null,
        ]);
    }

    private function canEditWithinLock(Visit $visit, User $by): bool
    {
        if (! $by->can('visits.record') || ! $visit->mother->isVisibleTo($by)) {
            return false;
        }
        if ((int) $visit->recorded_by === (int) $by->id) {
            return true;
        }

        return $by->hasRoleName(RoleName::Supervisor)
            && in_array($visit->mother->facility_id, $this->scope->facilityIdsFor($by) ?? [], true);
    }

    private function assertRange(mixed $value, float $min, float $max, string $message): void
    {
        $number = (float) $value;
        if ($number < $min || $number > $max) {
            throw new DomainException($message);
        }
    }

    /**
     * @return list<string>
     */
    private function visitRelations(): array
    {
        return [
            'mother', 'baby', 'pregnancy', 'scheduleItem', 'ancDetail.fetalObservations',
            'pncDetail', 'babyCheckupDetail', 'dangerSigns.dangerSign', 'labResults.type',
            'vaccinations', 'medications', 'referrals', 'growthMeasurements',
        ];
    }
}
