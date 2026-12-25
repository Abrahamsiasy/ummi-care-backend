<?php

namespace App\Listeners;

use App\Enums\ScheduleCancelReason;
use App\Events\MotherDied;
use App\Models\Mother;
use App\Services\ScheduleService;
use Illuminate\Contracts\Queue\ShouldQueue;

class CancelScheduleOnMotherDeath implements ShouldQueue
{
    public function __construct(private ScheduleService $schedules) {}

    public function handle(MotherDied $event): void
    {
        $mother = Mother::query()->find($event->motherId);
        if (! $mother) {
            return;
        }

        $this->schedules->cancelMotherItems($mother, ScheduleCancelReason::SubjectDied, false);
    }
}
