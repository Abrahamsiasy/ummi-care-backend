<?php

namespace App\Listeners;

use App\Events\MotherBecameHighRisk;
use App\Models\Mother;
use App\Services\ScheduleService;
use Illuminate\Contracts\Queue\ShouldQueue;

class AddHighRiskScheduleItems implements ShouldQueue
{
    public function __construct(private ScheduleService $schedules) {}

    public function handle(MotherBecameHighRisk $event): void
    {
        $mother = Mother::query()->find($event->motherId);
        if (! $mother) {
            return;
        }

        $this->schedules->onBecameHighRisk($mother);
    }
}
