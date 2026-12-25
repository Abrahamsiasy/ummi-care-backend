<?php

namespace App\Services\Api;

use App\Enums\AuditAction;
use App\Enums\MotherStatus;
use App\Enums\RoleName;
use App\Models\Allergy;
use App\Models\Area;
use App\Models\Baby;
use App\Models\Complication;
use App\Models\Consent;
use App\Models\ConsentText;
use App\Models\Delivery;
use App\Models\Device;
use App\Models\Facility;
use App\Models\FollowupAttempt;
use App\Models\GrowthMeasurement;
use App\Models\HealthCondition;
use App\Models\Illness;
use App\Models\Language;
use App\Models\Medication;
use App\Models\MissedVisitFollowup;
use App\Models\Mother;
use App\Models\MotherMidwifeAssignment;
use App\Models\ObstetricHistory;
use App\Models\Pregnancy;
use App\Models\Referral;
use App\Models\ScheduleItem;
use App\Models\ScheduleTemplate;
use App\Models\User;
use App\Models\Vaccination;
use App\Models\Visit;
use App\Services\Access\ScopeResolver;
use App\Services\AuditLogger;
use App\Services\Settings;
use App\Support\LookupRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SyncPullService
{
    /** @var list<string> */
    public const TABLES = [
        'mothers', 'consents', 'pregnancies', 'obstetric_histories', 'health_conditions',
        'allergies', 'medications', 'complications', 'vaccinations', 'deliveries', 'babies',
        'growth_measurements', 'illnesses', 'schedule_items', 'visits', 'referrals',
        'missed_visit_followups', 'followup_attempts',
    ];

    public function __construct(
        private ScopeResolver $scope,
        private SyncSerializer $serializer,
        private AuditLogger $audit,
        private DeviceService $devices,
    ) {}

    /**
     * @return array{data: array<string, mixed>, meta: array<string, mixed>}
     */
    public function pull(User $user, ?string $cursor, int $limit, ?Device $device = null): array
    {
        $limit = max(1, min($limit, 500));
        $decoded = $this->decode($cursor);
        $clinicHash = $this->clinicHash($user);
        $assignment = $this->assignmentState($user);
        $reset = $decoded !== null && ($decoded['clinic_hash'] ?? '') !== $clinicHash;
        $previousAssigned = $decoded['assigned_ids'] ?? [];
        $newlyAssigned = array_values(array_diff($assignment['ids'], $previousAssigned));
        $removedIds = array_values(array_diff($previousAssigned, $assignment['ids']));
        $assignmentChanged = $decoded !== null && ($decoded['assignment_hash'] ?? '') !== $assignment['hash'];

        if ($reset) {
            $decoded = null;
        }

        $motherIds = $this->downloadMotherIds($user);
        $babyIds = Baby::withTrashed()->whereIn('mother_id', $motherIds ?: [0])->pluck('id')->all();
        $canSensitive = $user->can('health.view_sensitive');
        $tables = $decoded['tables'] ?? [];
        $records = [];
        $restricted = 0;
        $remaining = $limit;
        $hasMore = false;

        foreach (self::TABLES as $table) {
            $records[$table] = [];
            if ($remaining <= 0) {
                $hasMore = true;

                continue;
            }

            $query = $this->queryFor($table, $motherIds, $babyIds);
            $mark = $tables[$table] ?? null;
            if ($mark) {
                $query->where(function (Builder $inner) use ($mark): void {
                    $inner->where('updated_at', '>', $mark['updated_at'])
                        ->orWhere(function (Builder $same) use ($mark): void {
                            $same->where('updated_at', $mark['updated_at'])->where('id', '>', $mark['id']);
                        });
                });
            }

            $rows = $query->orderBy('updated_at')->orderBy('id')->limit($remaining + 1)->get();
            if ($rows->count() > $remaining) {
                $hasMore = true;
                $rows = $rows->take($remaining);
            }

            foreach ($rows as $row) {
                if (! $canSensitive && (bool) $row->getAttribute('is_restricted')) {
                    $restricted++;
                    $tables[$table] = ['updated_at' => $row->updated_at?->toJSON(), 'id' => $row->id];

                    continue;
                }
                $records[$table][] = $table === 'visits'
                    ? $this->serializer->visit($row, $user, $canSensitive)
                    : $this->serializer->record($row, $user, $canSensitive);
                $tables[$table] = ['updated_at' => $row->updated_at?->toJSON(), 'id' => $row->id];
            }

            $remaining -= $rows->count();
        }

        if ($assignmentChanged && $newlyAssigned !== []) {
            $fullIds = Mother::query()->whereIn('id', $newlyAssigned)->pluck('id')->all();
            $fullBabies = Baby::withTrashed()->whereIn('mother_id', $fullIds ?: [0])->pluck('id')->all();
            foreach (self::TABLES as $table) {
                $existing = collect($records[$table])->pluck('uuid')->all();
                foreach ($this->queryFor($table, $fullIds, $fullBabies)->orderBy('id')->get() as $row) {
                    if (in_array($row->uuid, $existing, true)) {
                        continue;
                    }
                    if (! $canSensitive && (bool) $row->getAttribute('is_restricted')) {
                        $restricted++;

                        continue;
                    }
                    $records[$table][] = $table === 'visits'
                        ? $this->serializer->visit($row, $user, $canSensitive)
                        : $this->serializer->record($row, $user, $canSensitive);
                }
            }
        }

        $removedUuids = $removedIds === []
            ? []
            : Mother::withTrashed()->whereIn('id', $removedIds)->pluck('uuid')->all();

        $next = $this->encode([
            'tables' => $tables,
            'clinic_hash' => $clinicHash,
            'assignment_hash' => $assignment['hash'],
            'assigned_ids' => $assignment['ids'],
            'reference_at' => now()->toJSON(),
        ]);

        $counts = collect($records)->map(fn (array $rows): int => count($rows))->all();
        $this->audit->write(AuditAction::Synced, $user, null, ['counts' => $counts, 'restricted_count' => $restricted]);

        if ($device) {
            $device->update(['last_pull_at' => now()]);
        }

        return [
            'data' => [
                'reference' => $this->reference($decoded),
                'records' => $records,
            ],
            'meta' => [
                'next_cursor' => $next,
                'has_more' => $hasMore,
                'reset_required' => $reset,
                'removed_mothers' => $removedUuids,
                'restricted_count' => $restricted,
                'server_time' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * @return list<int>
     */
    private function downloadMotherIds(User $user): array
    {
        $since = now()->subDays(90);

        return Mother::withTrashed()
            ->visibleTo($user)
            ->where(function (Builder $query) use ($since): void {
                $query->where('status', MotherStatus::Active)
                    ->orWhere('updated_at', '>=', $since);
            })
            ->pluck('id')
            ->all();
    }

    /**
     * @param  list<int>  $motherIds
     * @param  list<int>  $babyIds
     * @return Builder<Model>
     */
    private function queryFor(string $table, array $motherIds, array $babyIds): Builder
    {
        $mothers = $motherIds ?: [0];
        $babies = $babyIds ?: [0];

        return match ($table) {
            'mothers' => Mother::withTrashed()->whereIn('id', $mothers),
            'consents' => Consent::withTrashed()->whereIn('mother_id', $mothers),
            'pregnancies' => Pregnancy::withTrashed()->whereIn('mother_id', $mothers),
            'obstetric_histories' => ObstetricHistory::withTrashed()->whereIn('mother_id', $mothers),
            'health_conditions' => HealthCondition::withTrashed()->where(function (Builder $q) use ($mothers, $babies): void {
                $q->where(fn (Builder $m) => $m->where('subject_type', 'mother')->whereIn('subject_id', $mothers))
                    ->orWhere(fn (Builder $b) => $b->where('subject_type', 'baby')->whereIn('subject_id', $babies));
            }),
            'allergies' => Allergy::withTrashed()->where(function (Builder $q) use ($mothers, $babies): void {
                $q->where(fn (Builder $m) => $m->where('subject_type', 'mother')->whereIn('subject_id', $mothers))
                    ->orWhere(fn (Builder $b) => $b->where('subject_type', 'baby')->whereIn('subject_id', $babies));
            }),
            'medications' => Medication::withTrashed()->where(function (Builder $q) use ($mothers, $babies): void {
                $q->where(fn (Builder $m) => $m->where('subject_type', 'mother')->whereIn('subject_id', $mothers))
                    ->orWhere(fn (Builder $b) => $b->where('subject_type', 'baby')->whereIn('subject_id', $babies));
            }),
            'complications' => Complication::withTrashed()->where(function (Builder $q) use ($mothers, $babies): void {
                $q->where(fn (Builder $m) => $m->where('subject_type', 'mother')->whereIn('subject_id', $mothers))
                    ->orWhere(fn (Builder $b) => $b->where('subject_type', 'baby')->whereIn('subject_id', $babies));
            }),
            'vaccinations' => Vaccination::withTrashed()->where(function (Builder $q) use ($mothers, $babies): void {
                $q->where(fn (Builder $m) => $m->where('subject_type', 'mother')->whereIn('subject_id', $mothers))
                    ->orWhere(fn (Builder $b) => $b->where('subject_type', 'baby')->whereIn('subject_id', $babies));
            }),
            'deliveries' => Delivery::withTrashed()->whereIn('mother_id', $mothers),
            'babies' => Baby::withTrashed()->whereIn('mother_id', $mothers),
            'growth_measurements' => GrowthMeasurement::withTrashed()->whereIn('baby_id', $babies),
            'illnesses' => Illness::withTrashed()->whereIn('baby_id', $babies),
            'schedule_items' => ScheduleItem::withTrashed()->whereIn('mother_id', $mothers),
            'visits' => Visit::withTrashed()->whereIn('mother_id', $mothers),
            'referrals' => Referral::withTrashed()->whereIn('mother_id', $mothers),
            'missed_visit_followups' => MissedVisitFollowup::withTrashed()->whereIn('mother_id', $mothers),
            'followup_attempts' => FollowupAttempt::withTrashed()->whereHas('followup', fn (Builder $q) => $q->withTrashed()->whereIn('mother_id', $mothers)),
            default => Mother::query()->whereRaw('1 = 0'),
        };
    }

    /**
     * @param  array<string, mixed>|null  $decoded
     * @return array<string, mixed>
     */
    private function reference(?array $decoded): array
    {
        $since = $decoded['reference_at'] ?? null;
        $changed = function (string $class) use ($since): bool {
            if (! $since) {
                return true;
            }

            return $class::query()->where('updated_at', '>', $since)->exists();
        };

        $lookups = [];
        foreach (LookupRegistry::all() as $slug => $class) {
            $key = str_replace('-', '_', $slug);
            $lookups[$key] = $changed($class)
                ? $class::query()->orderBy('id')->get()->map(fn ($row) => $row->toArray())->all()
                : [];
        }

        $settings = [];
        foreach (Settings::all() as $key => $value) {
            if (str_starts_with($key, 'api.') || str_starts_with($key, 'sync.') || str_starts_with($key, 'mother_app.') || str_starts_with($key, 'clinical.') || str_starts_with($key, 'alerts.')) {
                $settings[$key] = $value;
            }
        }

        return [
            'areas' => $changed(Area::class) ? Area::withTrashed()->orderBy('id')->get()->map->only(['id', 'name', 'code', 'level', 'parent_id', 'is_active', 'updated_at', 'deleted_at'])->all() : [],
            'facilities' => $changed(Facility::class) ? Facility::withTrashed()->orderBy('id')->get()->map->only(['id', 'name', 'code', 'area_id', 'facility_type_id', 'status', 'updated_at', 'deleted_at'])->all() : [],
            'lookups' => $lookups,
            'schedule_templates' => $changed(ScheduleTemplate::class) ? ScheduleTemplate::query()->with('items')->orderBy('id')->get()->toArray() : [],
            'languages' => $changed(Language::class) ? Language::query()->orderBy('id')->get()->toArray() : [],
            'consent_texts' => $changed(ConsentText::class) ? ConsentText::query()->orderBy('id')->get()->toArray() : [],
            'settings' => $settings,
        ];
    }

    private function clinicHash(User $user): string
    {
        $facilities = $this->scope->facilityIdsFor($user) ?? ['all'];
        $areas = $this->scope->areaIdsFor($user) ?? ['all'];
        sort($facilities);
        sort($areas);

        return hash('sha256', json_encode(['f' => $facilities, 'a' => $areas]));
    }

    /**
     * @return array{hash: string, ids: list<int>}
     */
    private function assignmentState(User $user): array
    {
        if (! $user->hasRoleName(RoleName::Midwife)) {
            $ids = Mother::query()->visibleTo($user)->orderBy('id')->pluck('id')->all();
        } else {
            $ids = MotherMidwifeAssignment::query()
                ->where('midwife_id', $user->id)
                ->whereNull('unassigned_at')
                ->orderBy('mother_id')
                ->pluck('mother_id')
                ->all();
        }

        return [
            'hash' => hash('sha256', json_encode($ids)),
            'ids' => $ids,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decode(?string $cursor): ?array
    {
        if (! $cursor) {
            return null;
        }

        $json = base64_decode($cursor, true);
        $data = is_string($json) ? json_decode($json, true) : null;

        return is_array($data) ? $data : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function encode(array $payload): string
    {
        return base64_encode(json_encode($payload));
    }
}
