<?php

namespace App\Listeners;

use App\Enums\ScheduleCancelReason;
use App\Events\BabyTransferred;
use App\Models\Baby;
use App\Services\ScheduleService;
use Illuminate\Contracts\Queue\ShouldQueue;

class CancelScheduleOnBabyTransfer implements ShouldQueue
{
    public function __construct(private ScheduleService $schedules) {}

    public function handle(BabyTransferred $event): void
    {
        $baby = Baby::query()->find($event->babyId);
        if (! $baby) {
            return;
        }

        $this->schedules->cancelBabyItems($baby, ScheduleCancelReason::TransferredOut);
    }
}
