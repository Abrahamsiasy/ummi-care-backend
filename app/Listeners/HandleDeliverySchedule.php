<?php

namespace App\Listeners;

use App\Enums\BirthOutcome;
use App\Enums\MotherDeliveryOutcome;
use App\Enums\ScheduleGenerationStatus;
use App\Events\DeliveryRecorded;
use App\Models\Delivery;
use App\Services\ScheduleGenerator;
use App\Services\ScheduleService;
use Illuminate\Contracts\Queue\ShouldQueue;

class HandleDeliverySchedule implements ShouldQueue
{
    public function __construct(
        private ScheduleService $schedules,
        private ScheduleGenerator $generator,
    ) {}

    public function handle(DeliveryRecorded $event): void
    {
        $delivery = Delivery::query()->with(['pregnancy.mother', 'babies'])->find($event->deliveryId);
        if (! $delivery) {
            return;
        }

        $this->schedules->completeForDelivery($delivery->pregnancy, $delivery->delivery_date->toDateString());

        $motherDied = $delivery->mother_outcome === MotherDeliveryOutcome::Died
            || $delivery->mother->status->value === 'deceased';

        if (! $motherDied) {
            $this->generator->forPostnatal($delivery->pregnancy->fresh(['mother', 'delivery']));
        }

        foreach ($delivery->babies as $baby) {
            if ($baby->birth_outcome === BirthOutcome::Stillbirth) {
                $baby->update(['schedule_status' => ScheduleGenerationStatus::NotNeeded]);
            }
        }
    }
}
