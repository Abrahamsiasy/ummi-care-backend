<?php

namespace App\Services;

use App\Enums\RiskLevel;
use App\Enums\ScheduleAppliesTo;
use App\Enums\ScheduleItemStatus;
use App\Support\Today;

class SchedulePreviewService
{
    public function __construct(private ScheduleGenerator $generator) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function forPregnancy(?string $lmp, string $edd, RiskLevel|string $riskLevel): array
    {
        $template = $this->generator->usableTemplate(ScheduleAppliesTo::Pregnancy);
        if (! $template) {
            return [];
        }

        $eddDate = Today::parse($edd);
        $days = (int) Settings::get('pregnancy.edd_days_from_lmp', 280);
        $lmpDate = $lmp
            ? Today::parse($lmp)
            : $eddDate->subDays($days);
        $highRisk = $riskLevel instanceof RiskLevel
            ? $riskLevel === RiskLevel::High
            : $riskLevel === RiskLevel::High->value;
        $today = Today::date();
        $rows = [];

        foreach ($template->items()->where('is_active', true)->get() as $item) {
            if (! $this->generator->conditionFits($item->condition, $highRisk)) {
                continue;
            }

            $anchor = $item->anchor->value === 'edd' ? $eddDate : $lmpDate;
            [$due, $start, $end] = $this->generator->datesFor($item, $anchor);
            $rows[] = [
                'label' => $item->label,
                'event_type' => $item->event_type->value,
                'due_date' => $due->toDateString(),
                'window_start' => $start->toDateString(),
                'window_end' => $end->toDateString(),
                'status' => $this->generator->statusFromDates($start, $end, $today)->value,
            ];
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forBaby(string $birthDate): array
    {
        $template = $this->generator->usableTemplate(ScheduleAppliesTo::Baby);
        if (! $template) {
            return [];
        }

        $birth = Today::parse($birthDate);
        $today = Today::date();
        $rows = [];

        foreach ($template->items()->where('is_active', true)->get() as $item) {
            [$due, $start, $end] = $this->generator->datesFor($item, $birth);
            $status = $this->generator->statusFromDates($start, $end, $today);
            $rows[] = [
                'label' => $item->label,
                'event_type' => $item->event_type->value,
                'due_date' => $due->toDateString(),
                'window_start' => $start->toDateString(),
                'window_end' => $end->toDateString(),
                'status' => $status instanceof ScheduleItemStatus ? $status->value : $status,
            ];
        }

        return $rows;
    }
}
