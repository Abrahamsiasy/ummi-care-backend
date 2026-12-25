<?php

namespace App\Listeners;

use App\Events\BabyRegistered;
use App\Models\Baby;
use App\Services\ScheduleGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;

class GenerateBabySchedule implements ShouldQueue
{
    public function __construct(private ScheduleGenerator $generator) {}

    public function handle(BabyRegistered $event): void
    {
        $baby = Baby::query()->with(['mother', 'delivery'])->find($event->babyId);
        if (! $baby) {
            return;
        }

        $this->generator->forBaby($baby);
    }
}
