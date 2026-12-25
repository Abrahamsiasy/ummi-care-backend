<?php

namespace App\Services\Api;

use App\Models\Baby;
use App\Models\Mother;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class SyncSerializer
{
    /** @var array<string, string> */
    private const UUID_FKS = [
        'mother_id' => 'mother',
        'baby_id' => 'baby',
        'pregnancy_id' => 'pregnancy',
        'delivery_id' => 'delivery',
        'visit_id' => 'visit',
        'schedule_item_id' => 'schedule_item',
        'missed_visit_followup_id' => 'missed_visit_followup',
        'followup_id' => 'missed_visit_followup',
        'completed_visit_id' => 'visit',
        'completed_vaccination_id' => 'vaccination',
        'anc_detail_id' => 'anc_detail',
    ];

    /** @var list<string> */
    private const HIDDEN = [
        'id', 'phone_hash', 'caregiver_phone_hash', 'password', 'remember_token',
    ];

    /**
     * @return array<string, mixed>
     */
    public function record(Model $model, User $user, bool $canSensitive): array
    {
        $data = [];
        foreach ($model->getAttributes() as $key => $value) {
            if (in_array($key, self::HIDDEN, true)) {
                continue;
            }
            $data[$key] = $this->castValue($model, $key, $value);
        }

        foreach (self::UUID_FKS as $column => $table) {
            if (! array_key_exists($column, $model->getAttributes())) {
                continue;
            }
            $id = $model->getAttribute($column);
            $data[str_replace('_id', '_uuid', $column)] = $id ? $this->uuidFor($table, (int) $id) : null;
            unset($data[$column]);
        }

        if (array_key_exists('subject_id', $model->getAttributes())) {
            $type = $model->getAttribute('subject_type');
            $id = $model->getAttribute('subject_id');
            $data['subject_uuid'] = $id ? $this->uuidFor((string) $type, (int) $id) : null;
            unset($data['subject_id']);
        }

        if (! $canSensitive && (bool) $model->getAttribute('is_restricted')) {
            return [];
        }

        $data['uuid'] = $model->getAttribute('uuid');
        $data['version'] = $model->getAttribute('version');
        $data['updated_at'] = optional($model->updated_at)?->toIso8601String();
        $data['deleted_at'] = optional($model->deleted_at)?->toIso8601String();

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function visit(Model $visit, User $user, bool $canSensitive): array
    {
        $data = $this->record($visit, $user, $canSensitive);
        $visit->loadMissing(['ancDetail.fetalObservations', 'pncDetail', 'babyCheckupDetail', 'dangerSigns', 'labResults']);

        if ($visit->ancDetail) {
            $data['anc'] = $this->record($visit->ancDetail, $user, $canSensitive);
            $data['fetal_observations'] = $visit->ancDetail->fetalObservations
                ->map(fn ($row) => $this->record($row, $user, $canSensitive))
                ->filter()
                ->values()
                ->all();
        }
        if ($visit->pncDetail) {
            $data['pnc'] = $this->record($visit->pncDetail, $user, $canSensitive);
        }
        if ($visit->babyCheckupDetail) {
            $data['baby_checkup'] = $this->record($visit->babyCheckupDetail, $user, $canSensitive);
        }
        $data['danger_signs'] = $visit->dangerSigns->map(fn ($row) => $this->record($row, $user, $canSensitive))->filter()->values()->all();
        $restricted = 0;
        $labs = [];
        foreach ($visit->labResults as $lab) {
            if ($lab->is_restricted && ! $canSensitive) {
                $restricted++;

                continue;
            }
            $labs[] = $this->record($lab, $user, $canSensitive);
        }
        $data['lab_results'] = $labs;
        $data['restricted_count'] = $restricted;

        return $data;
    }

    public function restrictedCount(iterable $rows, bool $canSensitive): int
    {
        if ($canSensitive) {
            return 0;
        }

        $count = 0;
        foreach ($rows as $row) {
            if ((bool) $row->getAttribute('is_restricted')) {
                $count++;
            }
        }

        return $count;
    }

    private function uuidFor(string $table, int $id): ?string
    {
        $class = match ($table) {
            'mother' => Mother::class,
            'baby' => Baby::class,
            default => 'App\\Models\\'.str_replace(' ', '', ucwords(str_replace('_', ' ', $table))),
        };

        if (! class_exists($class)) {
            return null;
        }

        return $class::withTrashed()->whereKey($id)->value('uuid');
    }

    private function castValue(Model $model, string $key, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        $casted = $model->getAttribute($key);
        if ($casted instanceof \BackedEnum) {
            return $casted->value;
        }
        if ($casted instanceof Carbon) {
            return $casted->toIso8601String();
        }
        if ($casted instanceof \DateTimeInterface) {
            return $casted->format('Y-m-d');
        }

        return $casted;
    }
}
