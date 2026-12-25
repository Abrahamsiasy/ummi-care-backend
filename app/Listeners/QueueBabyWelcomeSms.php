<?php

namespace App\Listeners;

use App\Events\BabyRegistered;
use App\Models\Baby;
use App\Services\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;

class QueueBabyWelcomeSms implements ShouldQueue
{
    public function __construct(private SmsService $sms) {}

    public function handle(BabyRegistered $event): void
    {
        $baby = Baby::query()->with(['mother', 'delivery.babies'])->find($event->babyId);
        if (! $baby?->mother) {
            return;
        }

        $this->sms->queueBabyWelcome($baby);
    }
}
