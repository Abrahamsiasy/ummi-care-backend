<?php

namespace App\Listeners;

use App\Enums\PregnancyStatus;
use App\Events\PregnancyCreated;
use App\Models\Pregnancy;
use App\Services\ScheduleGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;

class GeneratePregnancySchedule implements ShouldQueue
{
    public function __construct(private ScheduleGenerator $generator) {}

    public function handle(PregnancyCreated $event): void
    {
        $pregnancy = Pregnancy::query()->with('mother')->find($event->pregnancyId);
        if (! $pregnancy || $pregnancy->status !== PregnancyStatus::Active) {
            return;
        }

        $this->generator->forPregnancy($pregnancy);
    }
}
