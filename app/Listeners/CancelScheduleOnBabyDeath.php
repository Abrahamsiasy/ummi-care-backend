<?php

namespace App\Listeners;

use App\Enums\ScheduleCancelReason;
use App\Events\BabyDied;
use App\Models\Baby;
use App\Services\ScheduleService;
use Illuminate\Contracts\Queue\ShouldQueue;

class CancelScheduleOnBabyDeath implements ShouldQueue
{
    public function __construct(private ScheduleService $schedules) {}

    public function handle(BabyDied $event): void
    {
        $baby = Baby::query()->find($event->babyId);
        if (! $baby) {
            return;
        }

        $this->schedules->cancelBabyItems($baby, ScheduleCancelReason::SubjectDied);
    }
}
