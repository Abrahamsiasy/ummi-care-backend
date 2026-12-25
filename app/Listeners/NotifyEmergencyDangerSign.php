<?php

namespace App\Listeners;

use App\Enums\RoleName;
use App\Events\EmergencyDangerSign;
use App\Models\User;
use App\Models\Visit;
use App\Notifications\EmergencyDangerSignNotification;
use App\Services\Access\ScopeResolver;

class NotifyEmergencyDangerSign
{
    public function __construct(private ScopeResolver $scope) {}

    public function handle(EmergencyDangerSign $event): void
    {
        $visit = Visit::query()->with(['mother.assignedMidwives'])->find($event->visitId);
        if (! $visit?->mother) {
            return;
        }

        $mother = $visit->mother;
        $notification = new EmergencyDangerSignNotification($visit, $mother);
        $notified = [];

        User::query()->role(RoleName::Supervisor->value)->get()
            ->filter(fn (User $supervisor) => in_array($mother->facility_id, $this->scope->facilityIdsFor($supervisor) ?? [], true))
            ->each(function (User $supervisor) use ($notification, &$notified): void {
                $supervisor->notify($notification);
                $notified[] = $supervisor->id;
            });

        $mother->assignedMidwives
            ->reject(fn (User $midwife) => $midwife->id === $visit->recorded_by)
            ->each(function (User $midwife) use ($notification, &$notified): void {
                if (! in_array($midwife->id, $notified, true)) {
                    $midwife->notify($notification);
                    $notified[] = $midwife->id;
                }
            });

        User::query()->role(RoleName::ClinicalLead->value)->get()
            ->each(function (User $lead) use ($notification, $notified): void {
                if (! in_array($lead->id, $notified, true)) {
                    $lead->notify($notification);
                }
            });
    }
}
