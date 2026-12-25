<?php

namespace App\Services\Api;

use App\Models\Baby;
use App\Models\MissedVisitFollowup;
use App\Models\Mother;
use App\Models\Pregnancy;
use App\Models\Referral;
use App\Models\ScheduleItem;
use App\Models\Visit;

class ApiUuidResolver
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolve(array $data): array
    {
        $map = [
            'mother_uuid' => ['mother_id', Mother::class],
            'baby_uuid' => ['baby_id', Baby::class],
            'pregnancy_uuid' => ['pregnancy_id', Pregnancy::class],
            'visit_uuid' => ['visit_id', Visit::class],
            'schedule_item_uuid' => ['schedule_item_id', ScheduleItem::class],
            'referral_uuid' => ['referral_id', Referral::class],
            'followup_uuid' => ['followup_id', MissedVisitFollowup::class],
            'missed_visit_followup_uuid' => ['missed_visit_followup_id', MissedVisitFollowup::class],
        ];

        foreach ($map as $uuidKey => [$idKey, $class]) {
            if (! empty($data[$uuidKey]) && empty($data[$idKey])) {
                $data[$idKey] = $class::query()->where('uuid', $data[$uuidKey])->value('id');
            }
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->isList($value)
                    ? array_map(fn ($row) => is_array($row) ? $this->resolve($row) : $row, $value)
                    : $this->resolve($value);
            }
        }

        return $data;
    }

    public function mother(?string $uuid): ?Mother
    {
        return $uuid ? Mother::query()->where('uuid', $uuid)->first() : null;
    }

    public function baby(?string $uuid): ?Baby
    {
        return $uuid ? Baby::query()->where('uuid', $uuid)->first() : null;
    }

    /**
     * @param  array<mixed>  $value
     */
    private function isList(array $value): bool
    {
        return $value === [] || array_is_list($value);
    }
}
