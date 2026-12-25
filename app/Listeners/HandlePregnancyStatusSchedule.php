<?php

namespace App\Listeners;

use App\Enums\PregnancyStatus;
use App\Events\PregnancyStatusChanged;
use App\Models\Pregnancy;
use App\Services\ScheduleGenerator;
use App\Services\ScheduleService;
use Illuminate\Contracts\Queue\ShouldQueue;

class HandlePregnancyStatusSchedule implements ShouldQueue
{
    public function __construct(
        private ScheduleService $schedules,
        private ScheduleGenerator $generator,
    ) {}

    public function handle(PregnancyStatusChanged $event): void
    {
        $pregnancy = Pregnancy::query()->with('mother')->find($event->pregnancyId);
        if (! $pregnancy) {
            return;
        }

        match ($event->to) {
            PregnancyStatus::EndedEarly => $this->schedules->onPregnancyEndedEarly($pregnancy),
            PregnancyStatus::TransferredOut => $this->schedules->onPregnancyTransferred($pregnancy),
            PregnancyStatus::LostToFollowUp => $this->schedules->onPregnancyLost($pregnancy),
            PregnancyStatus::Active => $this->generator->forPregnancy($pregnancy),
            default => null,
        };
    }
}
