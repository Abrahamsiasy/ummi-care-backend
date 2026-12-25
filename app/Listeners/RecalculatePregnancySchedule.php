<?php

namespace App\Listeners;

use App\Events\PregnancyDatesChanged;
use App\Models\Pregnancy;
use App\Services\ScheduleService;
use Illuminate\Contracts\Queue\ShouldQueue;

class RecalculatePregnancySchedule implements ShouldQueue
{
    public function __construct(private ScheduleService $schedules) {}

    public function handle(PregnancyDatesChanged $event): void
    {
        $pregnancy = Pregnancy::query()->with('mother')->find($event->pregnancyId);
        if (! $pregnancy) {
            return;
        }

        $this->schedules->recalculatePregnancy($pregnancy);
    }
}
