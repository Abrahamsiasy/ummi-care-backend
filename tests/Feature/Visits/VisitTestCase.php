<?php

namespace Tests\Feature\Visits;

use App\Enums\DangerSignAppliesTo;
use App\Enums\RoleName;
use App\Enums\ScheduleItemStatus;
use App\Models\DangerSign;
use App\Models\Facility;
use App\Models\Mother;
use App\Models\ScheduleItem;
use App\Models\User;
use App\Services\ScheduleGenerator;
use Tests\Feature\Babies\BabyTestCase;

abstract class VisitTestCase extends BabyTestCase
{
    /**
     * @return list<array{danger_sign_id: int, present: bool}>
     */
    protected function answeredSigns(DangerSignAppliesTo $stage, array $presentIds = []): array
    {
        return DangerSign::query()->active()->where('applies_to', $stage)->get()
            ->map(fn (DangerSign $sign) => [
                'danger_sign_id' => $sign->id,
                'present' => in_array($sign->id, $presentIds, true),
            ])->all();
    }

    protected function generatePregnancySchedule(Mother $mother): void
    {
        $pregnancy = $mother->activePregnancy()->first() ?? $mother->pregnancies()->latest('id')->first();
        if ($pregnancy) {
            app(ScheduleGenerator::class)->forPregnancy($pregnancy->fresh(['mother']));
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function ancPayload(Mother $mother, User $by, array $overrides = []): array
    {
        $base = [
            'visit_type' => 'anc',
            'mother_id' => $mother->id,
            'pregnancy_id' => $mother->activePregnancy?->id,
            'visit_date' => now()->toDateString(),
            'location_type' => 'facility',
            'facility_id' => $mother->facility_id,
            'performed_by_user_id' => $by->id,
            'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::Pregnancy),
            'anc' => [
                'bp_systolic' => 120,
                'bp_diastolic' => 80,
            ],
        ];

        $payload = array_replace_recursive($base, $overrides);
        if (array_key_exists('danger_signs', $overrides)) {
            $payload['danger_signs'] = $overrides['danger_signs'];
        }

        return $payload;
    }

    protected function dueAncItem(Mother $mother): ?ScheduleItem
    {
        return ScheduleItem::query()
            ->where('mother_id', $mother->id)
            ->where('subject_type', 'mother')
            ->where('event_type', 'anc_contact')
            ->open()
            ->orderBy('due_date')
            ->first();
    }

    protected function markDue(ScheduleItem $item): ScheduleItem
    {
        $item->update([
            'status' => ScheduleItemStatus::Due,
            'window_start' => now()->subDay()->toDateString(),
            'window_end' => now()->addDays(3)->toDateString(),
            'due_date' => now()->toDateString(),
        ]);

        return $item->fresh();
    }

    protected function supervisorAt(Facility $clinic): User
    {
        return $this->makeStaff(RoleName::Supervisor, [], $clinic);
    }
}
