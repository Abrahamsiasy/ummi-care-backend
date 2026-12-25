<?php

namespace App\Services\Mothers;

use App\Enums\RiskLevel;
use App\Models\Mother;
use App\Models\Pregnancy;
use App\Services\SchedulePreviewService;
use App\Services\ScheduleService;
use App\Services\SmsService;

/**
 * Module 6 fills schedule cancel and preview. Module 8 cancels queued SMS.
 */
class LaterModuleHooks
{
    public function __construct(
        private ScheduleService $schedules,
        private SchedulePreviewService $preview,
        private SmsService $sms,
    ) {}

    public function cancelOpenScheduleItems(Mother $mother, string $reason): void
    {
        $this->schedules->cancelMotherItems($mother, $this->schedules->reasonFromHook($reason), true);
    }

    public function cancelQueuedSms(Mother $mother): void
    {
        $this->sms->cancelQueuedForMother($mother);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function previewSchedule(Pregnancy $pregnancy): array
    {
        $risk = $pregnancy->risk_level instanceof RiskLevel
            ? $pregnancy->risk_level
            : RiskLevel::from((string) $pregnancy->risk_level);

        return $this->preview->forPregnancy(
            $pregnancy->lmp_date?->toDateString(),
            $pregnancy->edd_date->toDateString(),
            $risk,
        );
    }
}
