<?php

namespace App\Services;

use App\Enums\BirthOutcome;
use App\Enums\ContentStatus;
use App\Enums\PregnancyStatus;
use App\Enums\RiskLevel;
use App\Enums\ScheduleAnchor;
use App\Enums\ScheduleAppliesTo;
use App\Enums\ScheduleCancelReason;
use App\Enums\ScheduleCompletedBy;
use App\Enums\ScheduleCondition;
use App\Enums\ScheduleEventType;
use App\Enums\ScheduleGenerationStatus;
use App\Enums\ScheduleItemStatus;
use App\Models\Baby;
use App\Models\Pregnancy;
use App\Models\ScheduleItem;
use App\Models\ScheduleTemplate;
use App\Models\ScheduleTemplateItem;
use App\Models\Vaccination;
use App\Support\Today;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

class ScheduleGenerator
{
    public function forPregnancy(Pregnancy $pregnancy): void
    {
        $pregnancy->loadMissing('mother');

        if ($pregnancy->status !== PregnancyStatus::Active) {
            return;
        }

        $template = $this->usableTemplate(ScheduleAppliesTo::Pregnancy);
        if (! $template) {
            $pregnancy->update(['schedule_status' => ScheduleGenerationStatus::Pending]);

            return;
        }

        $registration = Today::parse($pregnancy->mother->registration_date);
        $created = $this->generateFromTemplate(
            $template,
            $pregnancy,
            null,
            $registration,
            $this->isHighRisk($pregnancy),
        );

        if ($this->needsLateAncContact($template, $pregnancy, $registration)) {
            $this->createLateAncContact($pregnancy, $template);
        }

        $pregnancy->update([
            'schedule_template_id' => $template->id,
            'schedule_status' => ScheduleGenerationStatus::Generated,
        ]);

        unset($created);
    }

    public function forPostnatal(Pregnancy $pregnancy, ?CarbonImmutable $anchor = null, bool $sendReminder = true): void
    {
        $pregnancy->loadMissing(['mother', 'delivery']);

        if ($pregnancy->mother->status->value === 'deceased') {
            return;
        }

        $template = $this->usableTemplate(ScheduleAppliesTo::PostnatalMother);
        if (! $template) {
            $pregnancy->update(['schedule_status' => ScheduleGenerationStatus::Pending]);

            return;
        }

        $anchorDate = $anchor
            ?? ($pregnancy->delivery?->delivery_date
                ? Today::parse($pregnancy->delivery->delivery_date)
                : ($pregnancy->outcome_date ? Today::parse($pregnancy->outcome_date) : null));

        if (! $anchorDate) {
            $pregnancy->update(['schedule_status' => ScheduleGenerationStatus::Pending]);

            return;
        }

        $createdOn = Today::parse(($pregnancy->delivery?->created_at ?? $pregnancy->updated_at ?? now())
            ->timezone(config('app.display_timezone', 'Africa/Juba')));

        $this->generateFromTemplate(
            $template,
            $pregnancy,
            null,
            $createdOn,
            $this->isHighRisk($pregnancy),
            $anchorDate,
            $sendReminder,
        );

        $pregnancy->update(['schedule_status' => ScheduleGenerationStatus::Generated]);
    }

    public function forBaby(Baby $baby): void
    {
        $baby->loadMissing(['mother', 'delivery']);

        if ($baby->birth_outcome === BirthOutcome::Stillbirth || ! $baby->isLiveBirth()) {
            $baby->update(['schedule_status' => ScheduleGenerationStatus::NotNeeded]);

            return;
        }

        $template = $this->usableTemplate(ScheduleAppliesTo::Baby);
        if (! $template) {
            $baby->update(['schedule_status' => ScheduleGenerationStatus::Pending]);

            return;
        }

        $createdOn = Today::parse($baby->created_at->timezone(config('app.display_timezone', 'Africa/Juba')));

        $pregnancy = $baby->delivery?->pregnancy;
        $this->generateFromTemplate(
            $template,
            $pregnancy,
            $baby,
            $createdOn,
            (bool) $baby->mother->is_high_risk,
        );

        $baby->update(['schedule_status' => ScheduleGenerationStatus::Generated]);
    }

    public function usableTemplate(ScheduleAppliesTo $appliesTo): ?ScheduleTemplate
    {
        $approved = ScheduleTemplate::query()
            ->where('applies_to', $appliesTo)
            ->where('status', ContentStatus::Approved)
            ->orderByDesc('version')
            ->first();

        if ($approved) {
            return $approved;
        }

        // TODO TC-37: production refuses draft schedule templates until approved.
        if (Settings::get('schedule.allow_draft_templates', false)) {
            return ScheduleTemplate::query()
                ->where('applies_to', $appliesTo)
                ->where('status', ContentStatus::Draft)
                ->orderByDesc('version')
                ->orderByDesc('id')
                ->first();
        }

        return null;
    }

    public function pendingReason(ScheduleAppliesTo $appliesTo): string
    {
        if ($this->usableTemplate($appliesTo)) {
            return __('schedule.pending_retry');
        }

        return __('schedule.no_approved_template');
    }

    /**
     * @return list<ScheduleItem>
     */
    private function generateFromTemplate(
        ScheduleTemplate $template,
        ?Pregnancy $pregnancy,
        ?Baby $baby,
        CarbonImmutable $lateCutoff,
        bool $highRisk,
        ?CarbonImmutable $forcedAnchor = null,
        bool $sendReminder = true,
    ): array {
        $created = [];
        $today = Today::date();

        foreach ($template->items()->where('is_active', true)->with('vaccine')->get() as $item) {
            if (! $this->conditionFits($item->condition, $highRisk)) {
                continue;
            }

            if ($this->existingOpenOrCompleted($item, $pregnancy, $baby)) {
                continue;
            }

            $anchor = $forcedAnchor ?? $this->anchorDate($item->anchor, $pregnancy, $baby);
            if (! $anchor) {
                continue;
            }

            [$due, $windowStart, $windowEnd] = $this->datesFor($item, $anchor);
            $isVaccine = $item->event_type === ScheduleEventType::VaccineDose;
            $windowPassed = $windowEnd->lt($lateCutoff);

            if ($windowPassed && ! $isVaccine) {
                continue;
            }

            $vaccination = $isVaccine ? $this->matchingVaccination($item, $pregnancy, $baby) : null;
            $status = $this->statusFromDates($windowStart, $windowEnd, $today);
            $cancelReason = null;
            $completedBy = null;
            $completedOn = null;
            $completedVaccinationId = null;
            $missedOn = null;

            if ($vaccination) {
                $status = ScheduleItemStatus::Completed;
                $completedBy = ScheduleCompletedBy::Vaccination;
                $completedOn = $vaccination->given_date->toDateString();
                $completedVaccinationId = $vaccination->id;
            } elseif ($isVaccine && $windowEnd->lt($today)) {
                if ($this->pastCatchUpAge($baby, $item, $today)) {
                    $status = ScheduleItemStatus::Cancelled;
                    $cancelReason = ScheduleCancelReason::PastCatchUpAge;
                } else {
                    $status = ScheduleItemStatus::Missed;
                    $missedOn = $windowEnd->addDay()->toDateString();
                }
            } elseif ($status === ScheduleItemStatus::Missed) {
                $missedOn = $windowEnd->addDay()->toDateString();
            }

            $motherId = $baby?->mother_id ?? $pregnancy?->mother_id;
            $subjectType = $baby ? 'baby' : 'mother';
            $subjectId = $baby?->id ?? $pregnancy?->mother_id;

            $row = ScheduleItem::query()->create([
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'mother_id' => $motherId,
                'pregnancy_id' => $pregnancy?->id,
                'baby_id' => $baby?->id,
                'applies_to' => $template->applies_to,
                'schedule_template_id' => $template->id,
                'schedule_template_item_id' => $item->id,
                'event_type' => $item->event_type,
                'label' => $item->label,
                'vaccine_id' => $item->vaccine_id,
                'dose_number' => $item->dose_number,
                'condition' => $item->condition,
                'send_reminder' => $sendReminder && $item->send_reminder,
                'anchor_date' => $anchor->toDateString(),
                'due_date' => $due->toDateString(),
                'window_start' => $windowStart->toDateString(),
                'window_end' => $windowEnd->toDateString(),
                'is_manual' => false,
                'status' => $status,
                'status_changed_at' => now(),
                'completed_by' => $completedBy,
                'completed_vaccination_id' => $completedVaccinationId,
                'completed_on' => $completedOn,
                'completed_late' => $status === ScheduleItemStatus::Completed && $completedOn && Carbon::parse($completedOn)->gt($windowEnd),
                'missed_on' => $missedOn,
                'cancel_reason' => $cancelReason,
            ]);

            if ($vaccination) {
                $vaccination->update(['schedule_item_id' => $row->id]);
            }

            $created[] = $row;
        }

        return $created;
    }

    public function statusFromDates(CarbonImmutable $windowStart, CarbonImmutable $windowEnd, ?CarbonImmutable $today = null): ScheduleItemStatus
    {
        $today ??= Today::date();

        if ($today->lt($windowStart)) {
            return ScheduleItemStatus::Upcoming;
        }

        if ($today->lte($windowEnd)) {
            return ScheduleItemStatus::Due;
        }

        return ScheduleItemStatus::Missed;
    }

    public function conditionFits(ScheduleCondition $condition, bool $highRisk): bool
    {
        return match ($condition) {
            ScheduleCondition::Always => true,
            ScheduleCondition::HighRiskOnly => $highRisk,
            ScheduleCondition::NotHighRisk => ! $highRisk,
        };
    }

    public function anchorDate(ScheduleAnchor $anchor, ?Pregnancy $pregnancy, ?Baby $baby): ?CarbonImmutable
    {
        return match ($anchor) {
            ScheduleAnchor::Lmp => $this->lmpDate($pregnancy),
            ScheduleAnchor::Edd => $pregnancy?->edd_date ? Today::parse($pregnancy->edd_date) : null,
            ScheduleAnchor::DeliveryDate => $pregnancy?->delivery?->delivery_date
                ? Today::parse($pregnancy->delivery->delivery_date)
                : ($pregnancy?->outcome_date ? Today::parse($pregnancy->outcome_date) : null),
            ScheduleAnchor::BirthDate => $baby?->birth_date ? Today::parse($baby->birth_date) : null,
        };
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: CarbonImmutable}
     */
    public function datesFor(ScheduleTemplateItem $item, CarbonImmutable $anchor): array
    {
        $due = $anchor->addMonthsNoOverflow((int) $item->offset_months)->addDays((int) $item->offset_days);
        $start = $due->subDays((int) $item->window_before_days);
        $end = $due->addDays((int) $item->window_after_days);

        return [$due, $start, $end];
    }

    public function pastCatchUpAge(?Baby $baby, ScheduleTemplateItem $item, CarbonImmutable $today): bool
    {
        if (! $baby || $item->event_type !== ScheduleEventType::VaccineDose) {
            return false;
        }

        $max = $item->vaccine?->catch_up_max_age_months;
        if ($max === null) {
            return false;
        }

        // TODO TC-18: catch-up age comes from the vaccine row (seeded DEFAULT 59).
        return $baby->birth_date->diffInMonths($today) > (int) $max;
    }

    private function lmpDate(?Pregnancy $pregnancy): ?CarbonImmutable
    {
        if (! $pregnancy) {
            return null;
        }

        if ($pregnancy->lmp_date) {
            return Today::parse($pregnancy->lmp_date);
        }

        $days = (int) Settings::get('pregnancy.edd_days_from_lmp', 280);

        return Today::parse($pregnancy->edd_date)->subDays($days);
    }

    private function isHighRisk(Pregnancy $pregnancy): bool
    {
        return $pregnancy->risk_level === RiskLevel::High || (bool) $pregnancy->mother?->is_high_risk;
    }

    private function existingOpenOrCompleted(ScheduleTemplateItem $item, ?Pregnancy $pregnancy, ?Baby $baby): bool
    {
        $query = ScheduleItem::query()
            ->where('schedule_template_item_id', $item->id)
            ->whereIn('status', [
                ScheduleItemStatus::Upcoming,
                ScheduleItemStatus::Due,
                ScheduleItemStatus::Missed,
                ScheduleItemStatus::Completed,
            ]);

        if ($baby) {
            $query->where('subject_type', 'baby')->where('subject_id', $baby->id);
        } else {
            $query->where('subject_type', 'mother')->where('subject_id', $pregnancy?->mother_id)
                ->where('pregnancy_id', $pregnancy?->id);
        }

        return $query->exists();
    }

    private function matchingVaccination(ScheduleTemplateItem $item, ?Pregnancy $pregnancy, ?Baby $baby): ?Vaccination
    {
        $subjectType = $baby ? 'baby' : 'mother';
        $subjectId = $baby?->id ?? $pregnancy?->mother_id;

        return Vaccination::query()
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->where('vaccine_id', $item->vaccine_id)
            ->where('dose_number', $item->dose_number)
            ->first();
    }

    private function needsLateAncContact(ScheduleTemplate $template, Pregnancy $pregnancy, CarbonImmutable $registration): bool
    {
        $hasOpenAnc = ScheduleItem::query()
            ->where('pregnancy_id', $pregnancy->id)
            ->where('event_type', ScheduleEventType::AncContact)
            ->whereIn('status', [
                ScheduleItemStatus::Upcoming,
                ScheduleItemStatus::Due,
                ScheduleItemStatus::Missed,
                ScheduleItemStatus::Completed,
            ])
            ->exists();

        if ($hasOpenAnc) {
            return false;
        }

        $ancItems = $template->items()->where('is_active', true)->where('event_type', ScheduleEventType::AncContact)->get();
        if ($ancItems->isEmpty()) {
            return false;
        }

        foreach ($ancItems as $item) {
            $anchor = $this->anchorDate($item->anchor, $pregnancy, null);
            if (! $anchor) {
                continue;
            }
            [, , $windowEnd] = $this->datesFor($item, $anchor);
            if ($windowEnd->gte($registration)) {
                return false;
            }
        }

        return true;
    }

    private function createLateAncContact(Pregnancy $pregnancy, ScheduleTemplate $template): void
    {
        $exists = ScheduleItem::query()
            ->where('pregnancy_id', $pregnancy->id)
            ->where('is_manual', true)
            ->where('label', 'ANC contact (first visit after late registration)')
            ->where('status', '!=', ScheduleItemStatus::Cancelled)
            ->exists();

        if ($exists) {
            return;
        }

        $today = Today::date();
        $anchor = $this->lmpDate($pregnancy) ?? $today;

        ScheduleItem::query()->create([
            'subject_type' => 'mother',
            'subject_id' => $pregnancy->mother_id,
            'mother_id' => $pregnancy->mother_id,
            'pregnancy_id' => $pregnancy->id,
            'applies_to' => ScheduleAppliesTo::Pregnancy,
            'schedule_template_id' => $template->id,
            'schedule_template_item_id' => null,
            'event_type' => ScheduleEventType::AncContact,
            'label' => 'ANC contact (first visit after late registration)',
            'condition' => ScheduleCondition::Always,
            'send_reminder' => true,
            'anchor_date' => $anchor->toDateString(),
            'due_date' => $today->toDateString(),
            'window_start' => $today->toDateString(),
            'window_end' => $today->toDateString(),
            'is_manual' => true,
            'status' => ScheduleItemStatus::Due,
            'status_changed_at' => now(),
            'completed_late' => false,
        ]);
    }
}
