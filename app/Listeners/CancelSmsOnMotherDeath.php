<?php

namespace App\Listeners;

use App\Events\MotherDied;
use App\Models\Mother;
use App\Services\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;

class CancelSmsOnMotherDeath implements ShouldQueue
{
    public function __construct(private SmsService $sms) {}

    public function handle(MotherDied $event): void
    {
        $mother = Mother::query()->find($event->motherId);
        if (! $mother) {
            return;
        }

        $this->sms->cancelQueuedForMother($mother);
    }
}
