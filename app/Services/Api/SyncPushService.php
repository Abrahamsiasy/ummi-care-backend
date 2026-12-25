<?php

namespace App\Services\Api;

use App\Enums\ConsentMethod;
use App\Enums\ConsentType;
use App\Enums\RegistrationChannel;
use App\Enums\SyncMutationStatus;
use App\Exceptions\DomainException;
use App\Exceptions\DuplicateMotherFound;
use App\Models\Baby;
use App\Models\Delivery;
use App\Models\Device;
use App\Models\MissedVisitFollowup;
use App\Models\Mother;
use App\Models\Pregnancy;
use App\Models\ScheduleItem;
use App\Models\SyncMutation;
use App\Models\User;
use App\Models\Vaccination;
use App\Models\Visit;
use App\Services\Babies\BabyService;
use App\Services\Babies\DeliveryService;
use App\Services\FollowupService;
use App\Services\Mothers\ConsentService;
use App\Services\Mothers\HealthRecordService;
use App\Services\Mothers\MotherRegistrationService;
use App\Services\Mothers\MotherService;
use App\Services\Mothers\PregnancyService;
use App\Services\ReferralService;
use App\Services\ScheduleService;
use App\Services\Settings;
use App\Services\VisitService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SyncPushService
{
    public function __construct(
        private MotherRegistrationService $registration,
        private MotherService $mothers,
        private ConsentService $consents,
        private PregnancyService $pregnancies,
        private HealthRecordService $health,
        private DeliveryService $deliveries,
        private BabyService $babies,
        private VisitService $visits,
        private ReferralService $referrals,
        private FollowupService $followups,
        private ScheduleService $schedules,
        private ApiUuidResolver $uuids,
        private SyncConflictService $conflicts,
        private SyncSerializer $serializer,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    public function push(User $user, array $payload, ?Device $device = null): array
    {
        $mutations = $payload['mutations'] ?? [];
        $max = (int) Settings::get('sync.max_batch_size', 200);
        if (count($mutations) > $max) {
            throw ValidationException::withMessages([
                'mutations' => [__('api.batch_too_large', ['max' => $max])],
            ]);
        }

        $results = [];
        foreach ($mutations as $mutation) {
            $results[] = $this->processOne($user, $mutation, $device);
        }

        if ($device) {
            $device->update(['last_push_at' => now()]);
        }

        return $results;
    }

    /**
     * @param  array<string, mixed>  $mutation
     * @return array<string, mixed>
     */
    private function processOne(User $user, array $mutation, ?Device $device): array
    {
        $uuid = (string) ($mutation['mutation_uuid'] ?? '');
        $existing = $uuid !== '' ? SyncMutation::query()->where('mutation_uuid', $uuid)->first() : null;
        if ($existing) {
            return $existing->result;
        }

        $received = now();
        try {
            $result = DB::transaction(fn () => $this->apply($user, $mutation, $device));
        } catch (DuplicateMotherFound $e) {
            $result = [
                'mutation_uuid' => $uuid,
                'status' => SyncMutationStatus::DuplicateSuspected->value,
                'candidates' => $e->candidates->all(),
            ];
        } catch (DomainException $e) {
            $result = [
                'mutation_uuid' => $uuid,
                'status' => SyncMutationStatus::Rejected->value,
                'errors' => ['record' => [$e->getMessage()]],
            ];
        } catch (ValidationException $e) {
            $result = [
                'mutation_uuid' => $uuid,
                'status' => SyncMutationStatus::Rejected->value,
                'errors' => $e->errors(),
            ];
        } catch (Throwable $e) {
            report($e);
            $result = [
                'mutation_uuid' => $uuid,
                'status' => SyncMutationStatus::Rejected->value,
                'errors' => ['record' => [__('api.mutation_failed')]],
            ];
        }

        SyncMutation::query()->create([
            'mutation_uuid' => $uuid !== '' ? $uuid : (string) Str::uuid(),
            'device_id' => $device?->id,
            'user_id' => $user->id,
            'entity' => (string) ($mutation['entity'] ?? ''),
            'op' => (string) ($mutation['op'] ?? ''),
            'record_uuid' => (string) ($mutation['record_uuid'] ?? ''),
            'status' => $result['status'],
            'result' => $result,
            'received_at' => $received,
            'processed_at' => now(),
        ]);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $mutation
     * @return array<string, mixed>
     */
    private function apply(User $user, array $mutation, ?Device $device): array
    {
        $entity = (string) ($mutation['entity'] ?? '');
        $op = (string) ($mutation['op'] ?? '');
        $recordUuid = (string) ($mutation['record_uuid'] ?? '');
        $data = $this->uuids->resolve($mutation['data'] ?? []);
        $data['uuid'] = $data['uuid'] ?? $recordUuid;
        if ($device) {
            $data['device_id'] = $device->id;
        }

        if ($op === 'delete') {
            throw new DomainException(__('api.delete_not_supported'));
        }

        $missing = $this->missingParent($entity, $op, $data);
        if ($missing) {
            return [
                'mutation_uuid' => $mutation['mutation_uuid'] ?? null,
                'status' => SyncMutationStatus::MissingParent->value,
            ];
        }

        if (in_array($op, ['update', 'reschedule'], true) && $entity !== 'schedule_item') {
            return $this->applyUpdate($user, $entity, $recordUuid, $mutation, $data, $device);
        }

        $record = match ($entity) {
            'mother_registration' => $this->register($user, $data),
            'consent' => $this->createConsent($user, $data),
            'health_condition' => $this->createHealth($user, $data, 'condition'),
            'allergy' => $this->createHealth($user, $data, 'allergy'),
            'medication' => $this->createHealth($user, $data, 'medication'),
            'complication' => $this->createHealth($user, $data, 'complication'),
            'vaccination' => $this->createVaccination($user, $data),
            'delivery_bundle' => $this->createDelivery($user, $data),
            'visit_bundle' => $this->createVisit($user, $data),
            'followup_attempt' => $this->createAttempt($user, $data),
            'schedule_item' => $this->scheduleOp($user, $op, $recordUuid, $data),
            default => throw new DomainException(__('api.unknown_entity')),
        };

        return $this->applied($mutation, $record, $user);
    }

    /**
     * @param  array<string, mixed>  $mutation
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyUpdate(User $user, string $entity, string $recordUuid, array $mutation, array $data, ?Device $device): array
    {
        $record = $this->conflicts->findRecord($entity, $recordUuid);
        if (! $record) {
            return [
                'mutation_uuid' => $mutation['mutation_uuid'] ?? null,
                'status' => SyncMutationStatus::MissingParent->value,
            ];
        }

        $this->authorizeUpdate($user, $entity, $record);

        $baseVersion = $mutation['base_version'] ?? null;
        $changed = $mutation['changed_fields'] ?? $data['changed_fields'] ?? [];
        if ($baseVersion !== null && (int) $baseVersion !== (int) $record->version && is_array($changed) && $changed !== []) {
            $merge = $this->conflicts->merge($record, $changed, $data);
            if ($merge['apply'] !== []) {
                $this->conflicts->apply($entity, $record, $merge['apply'] + $data, $user);
                $record = $record->fresh();
            }
            if ($merge['conflicts'] !== []) {
                $this->conflicts->store($entity, $recordUuid, $user, $device, $merge['conflicts'], $merge['client'], $merge['server']);

                return [
                    'mutation_uuid' => $mutation['mutation_uuid'] ?? null,
                    'status' => SyncMutationStatus::Conflict->value,
                    'server' => $this->conflicts->serverCopy($record, $user),
                    'fields' => $merge['conflicts'],
                ];
            }

            return $this->applied($mutation, $record->fresh(), $user);
        }

        $updated = $this->conflicts->apply($entity, $record, $data, $user);

        return $this->applied($mutation, $updated, $user);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function register(User $user, array $data): Mother
    {
        if (! $user->can('mothers.create')) {
            throw new DomainException(__('api.forbidden'), 403);
        }

        $data['registration_channel'] = RegistrationChannel::MidwifeApp;
        $data['offline'] = true;
        $data['uuid'] = $data['uuid'] ?? null;
        $mother = $this->registration->register($data, $user);
        $this->registration->assignNumberOnSync($mother);

        return $mother->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createConsent(User $user, array $data): Model
    {
        $mother = $this->uuids->mother($data['mother_uuid'] ?? null) ?? Mother::query()->find($data['mother_id'] ?? 0);
        if (! $mother) {
            throw new DomainException(__('api.missing_parent'));
        }
        if (! $user->can('update', $mother) && ! $user->can('recordHealth', $mother)) {
            throw new DomainException(__('api.forbidden'), 403);
        }

        if (! empty($data['withdrawn']) || (($data['granted'] ?? true) === false && ! empty($data['withdrawn_reason']))) {
            return $this->consents->withdraw(
                $mother,
                ConsentType::from($data['consent_type']),
                (string) ($data['withdrawn_reason'] ?? $data['reason'] ?? ''),
                $user,
                ConsentMethod::from($data['method'] ?? ConsentMethod::VerbalWitnessed->value),
            );
        }

        return $this->consents->record($mother, $data, $user);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createHealth(User $user, array $data, string $kind): Model
    {
        $subject = $this->subject($data);
        if (! $subject) {
            throw new DomainException(__('api.missing_parent'));
        }
        $mother = $subject instanceof Baby ? $subject->mother : $subject;
        if (! $user->can('recordHealth', $mother) && ! ($subject instanceof Baby && $user->can('recordHealth', $subject))) {
            throw new DomainException(__('api.forbidden'), 403);
        }

        return match ($kind) {
            'condition' => $this->health->addCondition($subject, $data),
            'allergy' => $this->health->addAllergy($subject, $data),
            'medication' => $this->health->addMedication($subject, $data),
            default => $this->health->addComplication($subject, $data),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createVaccination(User $user, array $data): Vaccination
    {
        $subject = $this->subject($data);
        if (! $subject) {
            throw new DomainException(__('api.missing_parent'));
        }
        $mother = $subject instanceof Baby ? $subject->mother : $subject;
        if (! $user->can('recordHealth', $mother)) {
            throw new DomainException(__('api.forbidden'), 403);
        }

        return $this->health->addVaccination($subject, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createDelivery(User $user, array $data): Model
    {
        $pregnancy = Pregnancy::query()->find($data['pregnancy_id'] ?? 0)
            ?? Pregnancy::query()->where('uuid', $data['pregnancy_uuid'] ?? '')->first();
        if (! $pregnancy) {
            throw new DomainException(__('api.missing_parent'));
        }
        if (! $user->can('create', [Delivery::class, $pregnancy->mother])) {
            throw new DomainException(__('api.forbidden'), 403);
        }
        $data['pregnancy_id'] = $pregnancy->id;

        return $this->deliveries->record($data, $user);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createVisit(User $user, array $data): Visit
    {
        $mother = Mother::query()->find($data['mother_id'] ?? 0) ?? $this->uuids->mother($data['mother_uuid'] ?? null);
        if (! $mother) {
            throw new DomainException(__('api.missing_parent'));
        }
        if (! $user->can('create', [Visit::class, $mother])) {
            throw new DomainException(__('api.forbidden'), 403);
        }
        $data['mother_id'] = $mother->id;

        return $this->visits->record($data, $user);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createAttempt(User $user, array $data): Model
    {
        $followup = MissedVisitFollowup::query()->find($data['followup_id'] ?? $data['missed_visit_followup_id'] ?? 0)
            ?? MissedVisitFollowup::query()->where('uuid', $data['followup_uuid'] ?? $data['missed_visit_followup_uuid'] ?? '')->first();
        if (! $followup) {
            throw new DomainException(__('api.missing_parent'));
        }
        if (! $user->can('record', $followup)) {
            throw new DomainException(__('api.forbidden'), 403);
        }
        $this->followups->recordAttempt($followup, $data, $user);

        return $followup->attempts()->where('uuid', $data['uuid'] ?? '')->first()
            ?? $followup->attempts()->latest('id')->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function scheduleOp(User $user, string $op, string $recordUuid, array $data): ScheduleItem
    {
        if ($op === 'add_manual') {
            $subject = $this->subject($data);
            if (! $subject) {
                throw new DomainException(__('api.missing_parent'));
            }
            if (! $user->can('add', ScheduleItem::class)) {
                throw new DomainException(__('api.forbidden'), 403);
            }
            $data['uuid'] = $data['uuid'] ?? $recordUuid;

            return $this->schedules->addExtraVisit($subject, $data, $user);
        }

        $item = ScheduleItem::query()->where('uuid', $recordUuid)->first();
        if (! $item) {
            throw new DomainException(__('api.missing_parent'));
        }
        if (! $user->can('record', $item)) {
            throw new DomainException(__('api.forbidden'), 403);
        }

        return $this->schedules->reschedule($item, (string) $data['due_date'], (string) ($data['reason'] ?? ''), $user);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function missingParent(string $entity, string $op, array $data): bool
    {
        if (in_array($entity, ['mother_registration'], true)) {
            return false;
        }

        if (! empty($data['mother_uuid']) && empty($data['mother_id']) && ! Mother::query()->where('uuid', $data['mother_uuid'])->exists()) {
            return true;
        }
        if (! empty($data['baby_uuid']) && empty($data['baby_id']) && ! Baby::query()->where('uuid', $data['baby_uuid'])->exists()) {
            return true;
        }
        if (! empty($data['pregnancy_uuid']) && empty($data['pregnancy_id']) && ! Pregnancy::query()->where('uuid', $data['pregnancy_uuid'])->exists()) {
            return true;
        }
        if ($entity === 'followup_attempt') {
            $uuid = $data['followup_uuid'] ?? $data['missed_visit_followup_uuid'] ?? null;
            if ($uuid && empty($data['followup_id']) && empty($data['missed_visit_followup_id']) && ! MissedVisitFollowup::query()->where('uuid', $uuid)->exists()) {
                return true;
            }
        }
        if ($entity === 'schedule_item' && $op === 'reschedule') {
            return false;
        }

        return false;
    }

    private function authorizeUpdate(User $user, string $entity, Model $record): void
    {
        $allowed = match ($entity) {
            'mother' => $user->can('update', $record),
            'pregnancy' => $user->can('recordHealth', $record->mother),
            'obstetric_history' => $user->can('recordHealth', $record->mother),
            'health_condition', 'allergy', 'medication', 'complication' => $this->canWriteSubject($user, $record),
            'baby' => $user->can('update', $record),
            'visit', 'visit_bundle' => $user->can('update', $record),
            'referral' => $user->can('update', $record),
            default => false,
        };

        if (! $allowed) {
            throw new DomainException(__('api.forbidden'), 403);
        }
    }

    private function canWriteSubject(User $user, Model $record): bool
    {
        $subject = $record->subject;
        if ($subject instanceof Baby) {
            return $user->can('recordHealth', $subject);
        }
        if ($subject instanceof Mother) {
            return $user->can('recordHealth', $subject);
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function subject(array $data): Mother|Baby|null
    {
        if (! empty($data['baby_id']) || ! empty($data['baby_uuid'])) {
            return Baby::query()->find($data['baby_id'] ?? 0) ?? $this->uuids->baby($data['baby_uuid'] ?? null);
        }
        if (! empty($data['mother_id']) || ! empty($data['mother_uuid'])) {
            return Mother::query()->find($data['mother_id'] ?? 0) ?? $this->uuids->mother($data['mother_uuid'] ?? null);
        }
        if (($data['subject_type'] ?? null) === 'baby') {
            return $this->uuids->baby($data['subject_uuid'] ?? null);
        }
        if (($data['subject_type'] ?? null) === 'mother') {
            return $this->uuids->mother($data['subject_uuid'] ?? null);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $mutation
     * @return array<string, mixed>
     */
    private function applied(array $mutation, Model $record, User $user): array
    {
        $payload = [
            'mutation_uuid' => $mutation['mutation_uuid'] ?? null,
            'status' => SyncMutationStatus::Applied->value,
            'record_uuid' => $record->uuid ?? $mutation['record_uuid'] ?? null,
            'version' => $record->version ?? null,
        ];

        if ($record instanceof Mother) {
            $payload['mother_number'] = $record->mother_number;
        }
        if ($record instanceof Baby) {
            $payload['baby_number'] = $record->baby_number;
        }
        if ($record instanceof Visit) {
            $payload['server'] = $this->serializer->visit($record, $user, $user->can('health.view_sensitive'));
        }

        return $payload;
    }
}
