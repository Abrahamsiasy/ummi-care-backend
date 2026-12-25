<?php

namespace App\Listeners;

use App\Events\BirthDateChanged;
use App\Models\Delivery;
use App\Services\ScheduleService;
use Illuminate\Contracts\Queue\ShouldQueue;

class RecalculateBirthSchedule implements ShouldQueue
{
    public function __construct(private ScheduleService $schedules) {}

    public function handle(BirthDateChanged $event): void
    {
        $delivery = Delivery::query()->with(['pregnancy.mother', 'babies'])->find($event->deliveryId);
        if (! $delivery) {
            return;
        }

        $this->schedules->recalculateBirth($delivery->pregnancy);
    }
}
