<?php

namespace App\Services\Api;

use App\Enums\SyncConflictStatus;
use App\Exceptions\DomainException;
use App\Models\Allergy;
use App\Models\Baby;
use App\Models\Complication;
use App\Models\Device;
use App\Models\HealthCondition;
use App\Models\Medication;
use App\Models\Mother;
use App\Models\ObstetricHistory;
use App\Models\Pregnancy;
use App\Models\Referral;
use App\Models\ScheduleItem;
use App\Models\SyncConflict;
use App\Models\User;
use App\Models\Visit;
use App\Services\Babies\BabyService;
use App\Services\Mothers\HealthRecordService;
use App\Services\Mothers\MotherService;
use App\Services\Mothers\PregnancyService;
use App\Services\ReferralService;
use App\Services\VisitService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class SyncConflictService
{
    public function __construct(
        private MotherService $mothers,
        private PregnancyService $pregnancies,
        private HealthRecordService $health,
        private BabyService $babies,
        private VisitService $visits,
        private ReferralService $referrals,
        private ApiUuidResolver $uuids,
        private SyncSerializer $serializer,
    ) {}

    /**
     * @param  list<string>  $fields
     * @param  array<string, mixed>  $clientValues
     * @param  array<string, mixed>  $serverValues
     */
    public function store(string $entity, string $recordUuid, User $user, ?Device $device, array $fields, array $clientValues, array $serverValues): SyncConflict
    {
        return SyncConflict::query()->create([
            'entity' => $entity,
            'record_uuid' => $recordUuid,
            'user_id' => $user->id,
            'device_id' => $device?->id,
            'fields' => $fields,
            'client_values' => $clientValues,
            'server_values' => $serverValues,
            'status' => SyncConflictStatus::Open,
        ]);
    }

    public function keepServer(SyncConflict $conflict, User $by): SyncConflict
    {
        $conflict->update([
            'status' => SyncConflictStatus::KeptServer,
            'resolved_by' => $by->id,
            'resolved_at' => now(),
        ]);

        return $conflict->fresh();
    }

    public function applyClient(SyncConflict $conflict, User $by): SyncConflict
    {
        $record = $this->findRecord($conflict->entity, $conflict->record_uuid);
        if (! $record) {
            throw new DomainException(__('api.conflict_record_missing'), 404);
        }

        $this->apply($conflict->entity, $record, $conflict->client_values ?? [], $by);

        $conflict->update([
            'status' => SyncConflictStatus::AppliedClient,
            'resolved_by' => $by->id,
            'resolved_at' => now(),
        ]);

        return $conflict->fresh();
    }

    /**
     * @param  array<string, mixed>  $changedFields
     * @return array{apply: array<string, mixed>, conflicts: list<string>, server: array<string, mixed>, client: array<string, mixed>}
     */
    public function merge(Model $record, array $changedFields, array $clientData): array
    {
        $apply = [];
        $conflicts = [];
        $server = [];
        $client = [];

        foreach ($changedFields as $field => $meta) {
            $base = is_array($meta) ? ($meta['base_value'] ?? null) : $meta;
            $current = $this->plain($record->getAttribute($field));
            $incoming = $clientData[$field] ?? null;
            $server[$field] = $current;
            $client[$field] = $incoming;

            if ($this->same($current, $base)) {
                $apply[$field] = $incoming;
            } elseif (! $this->same($current, $incoming)) {
                $conflicts[] = $field;
            }
        }

        return [
            'apply' => $apply,
            'conflicts' => $conflicts,
            'server' => $server,
            'client' => $client,
        ];
    }

    public function findRecord(string $entity, string $uuid): ?Model
    {
        $class = match ($entity) {
            'mother', 'mother_registration' => Mother::class,
            'pregnancy' => Pregnancy::class,
            'obstetric_history' => ObstetricHistory::class,
            'health_condition' => HealthCondition::class,
            'allergy' => Allergy::class,
            'medication' => Medication::class,
            'complication' => Complication::class,
            'baby' => Baby::class,
            'visit', 'visit_bundle' => Visit::class,
            'referral' => Referral::class,
            'schedule_item' => ScheduleItem::class,
            default => null,
        };

        return $class ? $class::query()->where('uuid', $uuid)->first() : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function apply(string $entity, Model $record, array $data, User $by): Model
    {
        $data = $this->uuids->resolve($data);

        return match ($entity) {
            'mother' => $this->mothers->update($record, $data, $by),
            'pregnancy' => $this->pregnancies->update($record, $data),
            'obstetric_history' => $this->health->saveHistory($record->mother, $data),
            'health_condition' => $this->health->updateCondition($record, $data),
            'allergy' => $this->health->updateAllergy($record, $data),
            'medication' => $this->health->updateMedication($record, $data),
            'complication' => $this->health->updateComplication($record, $data),
            'baby' => $this->babies->updateProfile($record, $data),
            'visit', 'visit_bundle' => $this->visits->update($record, $data, $by),
            'referral' => $this->referrals->updateStatus($record, $data, $by),
            default => throw new DomainException(__('api.unknown_entity')),
        };
    }

    public function serverCopy(Model $record, User $user): array
    {
        return $this->serializer->record($record, $user, $user->can('health.view_sensitive'));
    }

    private function plain(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }
        if ($value instanceof \DateTimeInterface) {
            return $value instanceof CarbonInterface && $value->format('H:i:s') !== '00:00:00'
                ? $value->toIso8601String()
                : $value->format('Y-m-d');
        }

        return $value;
    }

    private function same(mixed $left, mixed $right): bool
    {
        if (is_bool($left) || is_bool($right)) {
            return (bool) $left === (bool) $right;
        }

        return (string) ($left ?? '') === (string) ($right ?? '');
    }
}
