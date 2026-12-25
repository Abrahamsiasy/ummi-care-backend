<?php

namespace App\Listeners;

use App\Events\MotherNoLongerHighRisk;
use App\Models\Mother;
use App\Services\ScheduleService;
use Illuminate\Contracts\Queue\ShouldQueue;

class RemoveHighRiskScheduleItems implements ShouldQueue
{
    public function __construct(private ScheduleService $schedules) {}

    public function handle(MotherNoLongerHighRisk $event): void
    {
        $mother = Mother::query()->find($event->motherId);
        if (! $mother) {
            return;
        }

        $this->schedules->onNoLongerHighRisk($mother);
    }
}
