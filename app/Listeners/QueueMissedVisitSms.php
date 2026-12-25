<?php

namespace App\Listeners;

use App\Events\ScheduleItemMissed;
use App\Models\ScheduleItem;
use App\Services\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;

class QueueMissedVisitSms implements ShouldQueue
{
    public function __construct(private SmsService $sms) {}

    public function handle(ScheduleItemMissed $event): void
    {
        $item = ScheduleItem::query()->with(['mother', 'baby'])->find($event->scheduleItemId);
        if (! $item?->mother) {
            return;
        }

        $this->sms->queueMissedVisit($item);
    }
}
