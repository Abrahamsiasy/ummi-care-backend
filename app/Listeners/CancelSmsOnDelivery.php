<?php

namespace App\Listeners;

use App\Events\DeliveryRecorded;
use App\Models\Delivery;
use App\Services\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;

class CancelSmsOnDelivery implements ShouldQueue
{
    public function __construct(private SmsService $sms) {}

    public function handle(DeliveryRecorded $event): void
    {
        $delivery = Delivery::query()->with('babies')->find($event->deliveryId);
        if (! $delivery) {
            return;
        }

        $this->sms->cancelQueuedForDelivery($delivery);
    }
}
