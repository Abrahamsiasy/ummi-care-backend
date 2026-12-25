<?php

namespace App\Listeners;

use App\Events\PregnancyCreated;
use App\Models\Pregnancy;
use App\Services\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;

class QueueRegistrationWelcomeSms implements ShouldQueue
{
    public function __construct(private SmsService $sms) {}

    public function handle(PregnancyCreated $event): void
    {
        $pregnancy = Pregnancy::query()->with('mother')->find($event->pregnancyId);
        if (! $pregnancy?->mother) {
            return;
        }

        $this->sms->queueRegistrationWelcome($pregnancy);
    }
}
