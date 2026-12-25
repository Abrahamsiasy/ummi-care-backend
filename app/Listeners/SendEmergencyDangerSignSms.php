<?php

namespace App\Listeners;

use App\Enums\RoleName;
use App\Events\EmergencyDangerSign;
use App\Models\User;
use App\Models\Visit;
use App\Notifications\EmergencyDangerSignSms;
use App\Services\Access\ScopeResolver;
use App\Services\Settings;
use App\Support\Phone;

class SendEmergencyDangerSignSms
{
    public function __construct(private ScopeResolver $scope) {}

    public function handle(EmergencyDangerSign $event): void
    {
        if (! Settings::get('sms.enabled') || ! Settings::get('alerts.sms_supervisors_on_emergency')) {
            return;
        }

        $visit = Visit::query()->with('mother')->find($event->visitId);
        if (! $visit?->mother) {
            return;
        }

        $mother = $visit->mother;
        $notification = new EmergencyDangerSignSms($visit, $mother);

        User::query()->role(RoleName::Supervisor->value)->get()
            ->filter(fn (User $supervisor) => in_array($mother->facility_id, $this->scope->facilityIdsFor($supervisor) ?? [], true))
            ->each(function (User $supervisor) use ($notification): void {
                if (Phone::normalise($supervisor->phone) === null) {
                    return;
                }
                $supervisor->notify($notification);
            });
    }
}
