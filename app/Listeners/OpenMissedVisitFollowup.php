<?php

namespace App\Listeners;

use App\Events\ScheduleItemMissed;
use App\Services\FollowupService;

class OpenMissedVisitFollowup
{
    public function __construct(private FollowupService $followups) {}

    public function handle(ScheduleItemMissed $event): void
    {
        $this->followups->openForMissedItem($event->scheduleItemId);
    }
}
