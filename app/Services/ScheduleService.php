<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\PregnancyStatus;
use App\Enums\ScheduleAppliesTo;
use App\Enums\ScheduleCancelReason;
use App\Enums\ScheduleCompletedBy;
use App\Enums\ScheduleCondition;
use App\Enums\ScheduleEventType;
use App\Enums\ScheduleGenerationStatus;
use App\Enums\ScheduleItemStatus;
use App\Events\ScheduleItemMissed;
use App\Exceptions\DomainException;
use App\Models\Baby;
use App\Models\Mother;
use App\Models\Pregnancy;
use App\Models\ScheduleItem;
use App\Models\ScheduleTemplate;
use App\Models\User;
use App\Models\Vaccination;
use App\Support\ScheduleVisit;
use App\Support\Today;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ScheduleService
{
    public const EARLY_VISIT_DAYS = 14;

    public function __construct(
        private ScheduleGenerator $generator,
        private AuditLogger $audit,
    ) {}

    public function statusFromDates(CarbonImmutable $windowStart, CarbonImmutable $windowEnd, ?CarbonImmutable $today = null): ScheduleItemStatus
    {
        return $this->generator->statusFromDates($windowStart, $windowEnd, $today);
    }

    public function refreshStatuses(): int
    {
        $today = Today::date();
        $moved = 0;

        ScheduleItem::query()
            ->whereIn('status', [ScheduleItemStatus::Upcoming, ScheduleItemStatus::Due])
            ->orderBy('id')
            ->chunkById(500, function ($items) use ($today, &$moved): void {
                foreach ($items as $item) {
                    $moved += $this->refreshOne($item, $today) ? 1 : 0;
                }
            });

        $this->cancelPastCatchUp($today);

        return $moved;
    }

    public function generatePending(): int
    {
        $count = 0;

        Pregnancy::query()
            ->where('schedule_status', ScheduleGenerationStatus::Pending)
            ->orderBy('id')
            ->each(function (Pregnancy $pregnancy) use (&$count): void {
                if ($pregnancy->status === PregnancyStatus::Active) {
                    $this->generator->forPregnancy($pregnancy->fresh(['mother']));
                } elseif ($pregnancy->status === PregnancyStatus::Delivered) {
                    $this->generator->forPostnatal($pregnancy->fresh(['mother', 'delivery']));
                } elseif ($pregnancy->status === PregnancyStatus::EndedEarly && Settings::get('schedule.pnc_after_early_loss', true)) {
                    $anchor = $pregnancy->outcome_date
                        ? Today::parse($pregnancy->outcome_date)
                        : Today::date();
                    $this->generator->forPostnatal($pregnancy->fresh(['mother', 'delivery']), $anchor, false);
                }
                $count++;
            });

        Baby::query()
            ->where('schedule_status', ScheduleGenerationStatus::Pending)
            ->orderBy('id')
            ->each(function (Baby $baby) use (&$count): void {
                $this->generator->forBaby($baby->fresh(['mother', 'delivery']));
                $count++;
            });

        return $count;
    }

    public function completeForVisit(ScheduleVisit $visit): ?ScheduleItem
    {
        if ($visit->scheduleItemId) {
            $item = ScheduleItem::query()->find($visit->scheduleItemId);
            if (! $item
                || $item->subject_type !== $visit->subjectType
                || (int) $item->subject_id !== $visit->subjectId
                || ! $item->isOpen()) {
                throw new DomainException(__('schedule.visit_item_mismatch'), 422);
            }

            return $this->complete($item, ScheduleCompletedBy::Visit, $visit->visitDate->toDateString());
        }

        $event = match ($visit->visitType) {
            'anc' => ScheduleEventType::AncContact,
            'pnc_mother' => ScheduleEventType::PncContact,
            'baby_checkup' => ScheduleEventType::BabyCheckup,
            default => null,
        };

        if (! $event) {
            return null;
        }

        $open = ScheduleItem::query()
            ->where('subject_type', $visit->subjectType)
            ->where('subject_id', $visit->subjectId)
            ->where('event_type', $event)
            ->open()
            ->orderBy('due_date')
            ->get();

        $match = $open->first(fn (ScheduleItem $item) => $item->status === ScheduleItemStatus::Due)
            ?? $open->first(fn (ScheduleItem $item) => $item->status === ScheduleItemStatus::Missed)
            ?? $open->first(function (ScheduleItem $item) use ($visit) {
                if ($item->status !== ScheduleItemStatus::Upcoming) {
                    return false;
                }

                $early = Today::parse($item->window_start)->subDays(self::EARLY_VISIT_DAYS);

                return $visit->visitDate->gte($early);
            });

        if (! $match) {
            return null;
        }

        return $this->complete($match, ScheduleCompletedBy::Visit, $visit->visitDate->toDateString());
    }

    public function completeForVaccination(Vaccination $vaccination): ?ScheduleItem
    {
        $item = ScheduleItem::query()
            ->where('subject_type', $vaccination->subject_type)
            ->where('subject_id', $vaccination->subject_id)
            ->where('vaccine_id', $vaccination->vaccine_id)
            ->where('dose_number', $vaccination->dose_number)
            ->open()
            ->orderBy('due_date')
            ->first();

        if (! $item) {
            return null;
        }

        $completed = $this->complete($item, ScheduleCompletedBy::Vaccination, $vaccination->given_date->toDateString(), $vaccination->id);
        $vaccination->update(['schedule_item_id' => $completed->id]);

        return $completed;
    }

    public function completeForDelivery(Pregnancy $pregnancy, string $deliveryDate): void
    {
        $item = ScheduleItem::query()
            ->where('pregnancy_id', $pregnancy->id)
            ->where('event_type', ScheduleEventType::DeliveryDue)
            ->open()
            ->first();

        if ($item) {
            $this->complete($item, ScheduleCompletedBy::Delivery, $deliveryDate);
        }

        $this->cancelOpen(
            ScheduleItem::query()->where('pregnancy_id', $pregnancy->id)->where('applies_to', ScheduleAppliesTo::Pregnancy)->open(),
            ScheduleCancelReason::Delivered,
        );
    }

    public function undoVisit(?int $visitId, ?int $scheduleItemId = null): void
    {
        $query = ScheduleItem::query()->where('completed_by', ScheduleCompletedBy::Visit);
        if ($visitId) {
            $query->where('completed_visit_id', $visitId);
        } elseif ($scheduleItemId) {
            $query->whereKey($scheduleItemId);
        } else {
            return;
        }

        $query->get()->each(fn (ScheduleItem $item) => $this->reopen($item));
    }

    public function undoVaccination(Vaccination $vaccination): void
    {
        $item = ScheduleItem::query()
            ->where('completed_vaccination_id', $vaccination->id)
            ->where('status', ScheduleItemStatus::Completed)
            ->first();

        if ($item) {
            $this->reopen($item);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addExtraVisit(Mother|Baby $subject, array $data, User $by): ScheduleItem
    {
        $due = Today::parse($data['due_date']);
        if ($due->lt(Today::date())) {
            throw new DomainException(__('schedule.due_today_or_later'));
        }

        $event = ScheduleEventType::from($data['event_type']);
        if (! in_array($event, [ScheduleEventType::AncContact, ScheduleEventType::PncContact, ScheduleEventType::BabyCheckup, ScheduleEventType::Other], true)) {
            throw new DomainException(__('schedule.extra_event_invalid'));
        }

        $before = (int) ($data['window_before_days'] ?? 0);
        $after = (int) ($data['window_after_days'] ?? 7);
        $start = $due->subDays($before);
        $end = $due->addDays($after);
        $mother = $subject instanceof Baby ? $subject->mother : $subject;
        $pregnancy = $subject instanceof Mother ? $subject->activePregnancy : $subject->delivery?->pregnancy;

        return ScheduleItem::query()->create([
            'uuid' => $data['uuid'] ?? null,
            'subject_type' => $subject instanceof Baby ? 'baby' : 'mother',
            'subject_id' => $subject->id,
            'mother_id' => $mother->id,
            'pregnancy_id' => $pregnancy?->id,
            'baby_id' => $subject instanceof Baby ? $subject->id : null,
            'applies_to' => $subject instanceof Baby
                ? ScheduleAppliesTo::Baby
                : ($event === ScheduleEventType::PncContact ? ScheduleAppliesTo::PostnatalMother : ScheduleAppliesTo::Pregnancy),
            'event_type' => $event,
            'label' => $data['label'],
            'condition' => ScheduleCondition::Always,
            'send_reminder' => true,
            'anchor_date' => $due->toDateString(),
            'due_date' => $due->toDateString(),
            'window_start' => $start->toDateString(),
            'window_end' => $end->toDateString(),
            'is_manual' => true,
            'status' => $this->statusFromDates($start, $end),
            'status_changed_at' => now(),
            'completed_late' => false,
            'created_by' => $by->id,
        ]);
    }

    public function reschedule(ScheduleItem $item, string $dueDate, string $reason, User $by): ScheduleItem
    {
        if (! $item->isOpen()) {
            throw new DomainException(__('schedule.cannot_reschedule'));
        }
        if (blank($reason)) {
            throw new DomainException(__('schedule.reason_required'));
        }

        $due = Today::parse($dueDate);
        if ($due->lt(Today::date())) {
            throw new DomainException(__('schedule.due_today_or_later'));
        }

        $lengthBefore = Today::parse($item->window_start)->diffInDays(Today::parse($item->due_date));
        $lengthAfter = Today::parse($item->due_date)->diffInDays(Today::parse($item->window_end));
        $start = $due->subDays($lengthBefore);
        $end = $due->addDays($lengthAfter);

        $item->update([
            'original_due_date' => $item->original_due_date ?? $item->due_date,
            'reschedule_reason' => $reason,
            'due_date' => $due->toDateString(),
            'window_start' => $start->toDateString(),
            'window_end' => $end->toDateString(),
            'status' => $this->statusFromDates($start, $end),
            'status_changed_at' => now(),
            'updated_by' => $by->id,
        ]);

        return $item->fresh();
    }

    public function cancelManual(ScheduleItem $item, string $note, User $by): ScheduleItem
    {
        if (! $item->isOpen()) {
            throw new DomainException(__('schedule.cannot_cancel'));
        }
        if (blank($note)) {
            throw new DomainException(__('schedule.reason_required'));
        }

        $item->update([
            'status' => ScheduleItemStatus::Cancelled,
            'cancel_reason' => ScheduleCancelReason::Manual,
            'status_changed_at' => now(),
            'updated_by' => $by->id,
        ]);

        $this->audit->write(AuditAction::Updated, $item, null, ['cancel_note' => $note]);
        app(FollowupService::class)->resolveForItem($item->fresh(), 'cancelled');

        return $item->fresh();
    }

    public function completeManual(ScheduleItem $item, string $date, string $note, User $by): ScheduleItem
    {
        if (! $item->isOpen()) {
            throw new DomainException(__('schedule.cannot_complete'));
        }
        if (blank($note) || blank($date)) {
            throw new DomainException(__('schedule.complete_fields_required'));
        }

        $completed = $this->complete($item, ScheduleCompletedBy::Manual, $date);
        $completed->update(['updated_by' => $by->id]);
        $this->audit->write(AuditAction::Updated, $completed, null, ['complete_note' => $note]);

        return $completed->fresh();
    }

    public function recalculatePregnancy(Pregnancy $pregnancy): void
    {
        $pregnancy->loadMissing(['mother', 'delivery']);
        $items = ScheduleItem::query()
            ->where('pregnancy_id', $pregnancy->id)
            ->where('applies_to', ScheduleAppliesTo::Pregnancy)
            ->open()
            ->whereNotNull('schedule_template_item_id')
            ->whereNull('original_due_date')
            ->with('templateItem')
            ->get();

        foreach ($items as $item) {
            $this->recalculateItem($item, $pregnancy, null);
        }

        if ($pregnancy->status === PregnancyStatus::Active) {
            $this->generator->forPregnancy($pregnancy->fresh(['mother']));
        }
    }

    public function recalculateBirth(Pregnancy $pregnancy): void
    {
        $pregnancy->loadMissing(['mother', 'delivery', 'delivery.babies']);

        $items = ScheduleItem::query()
            ->where('pregnancy_id', $pregnancy->id)
            ->whereIn('applies_to', [ScheduleAppliesTo::PostnatalMother, ScheduleAppliesTo::Baby])
            ->open()
            ->whereNotNull('schedule_template_item_id')
            ->whereNull('original_due_date')
            ->with('templateItem')
            ->get();

        foreach ($items as $item) {
            $baby = $item->baby_id ? $pregnancy->delivery?->babies->firstWhere('id', $item->baby_id) : null;
            $this->recalculateItem($item, $pregnancy, $baby);
        }

        if ($pregnancy->delivery) {
            $this->generator->forPostnatal($pregnancy->fresh(['mother', 'delivery']));
            foreach ($pregnancy->delivery->babies as $baby) {
                if ($baby->isLiveBirth()) {
                    $this->generator->forBaby($baby->fresh(['mother', 'delivery']));
                }
            }
        }
    }

    public function onBecameHighRisk(Mother $mother): void
    {
        $pregnancy = $mother->activePregnancy;
        if (! $pregnancy) {
            return;
        }

        $today = Today::date();
        $this->cancelOpen(
            ScheduleItem::query()
                ->where('mother_id', $mother->id)
                ->where('condition', ScheduleCondition::NotHighRisk)
                ->whereDate('due_date', '>=', $today->toDateString())
                ->open(),
            ScheduleCancelReason::NowHighRisk,
        );

        $this->addRiskItems($pregnancy, ScheduleCondition::HighRiskOnly, $today);
    }

    public function onNoLongerHighRisk(Mother $mother): void
    {
        $pregnancy = $mother->activePregnancy;
        if (! $pregnancy) {
            return;
        }

        $today = Today::date();
        $this->cancelOpen(
            ScheduleItem::query()
                ->where('mother_id', $mother->id)
                ->where('condition', ScheduleCondition::HighRiskOnly)
                ->whereDate('due_date', '>=', $today->toDateString())
                ->open(),
            ScheduleCancelReason::NoLongerHighRisk,
        );

        $this->addRiskItems($pregnancy, ScheduleCondition::NotHighRisk, $today);
    }

    public function onPregnancyEndedEarly(Pregnancy $pregnancy): void
    {
        $this->cancelOpen(
            ScheduleItem::query()->where('pregnancy_id', $pregnancy->id)->where('applies_to', ScheduleAppliesTo::Pregnancy)->open(),
            ScheduleCancelReason::PregnancyEnded,
        );

        // TODO TC-21: postnatal checks after an early loss are a setting, default true, with no reminder SMS.
        if (Settings::get('schedule.pnc_after_early_loss', true)) {
            $anchor = $pregnancy->outcome_date
                ? Today::parse($pregnancy->outcome_date)
                : Today::date();
            $this->generator->forPostnatal($pregnancy->fresh(['mother', 'delivery']), $anchor, false);
        }
    }

    public function onPregnancyTransferred(Pregnancy $pregnancy): void
    {
        $this->cancelOpen(
            ScheduleItem::query()->where('pregnancy_id', $pregnancy->id)->open(),
            ScheduleCancelReason::TransferredOut,
        );
    }

    public function onPregnancyLost(Pregnancy $pregnancy): void
    {
        $today = Today::date();
        $this->cancelOpen(
            ScheduleItem::query()
                ->where('pregnancy_id', $pregnancy->id)
                ->open()
                ->whereDate('due_date', '>=', $today->toDateString()),
            ScheduleCancelReason::LostToFollowUp,
        );
    }

    public function cancelMotherItems(Mother $mother, ScheduleCancelReason $reason, bool $includeBabies = true): void
    {
        $this->cancelOpen(
            ScheduleItem::query()->where('mother_id', $mother->id)->where('subject_type', 'mother')->open(),
            $reason,
        );

        if ($includeBabies) {
            $this->cancelOpen(
                ScheduleItem::query()->where('mother_id', $mother->id)->where('subject_type', 'baby')->open(),
                $reason,
            );
        }
    }

    public function cancelBabyItems(Baby $baby, ScheduleCancelReason $reason): void
    {
        $this->cancelOpen(
            ScheduleItem::query()->where('baby_id', $baby->id)->open(),
            $reason,
        );
    }

    /**
     * @return array{changed: int, clinics: array<int, int>}
     */
    public function applyTemplate(ScheduleTemplate $template, bool $dryRun = false): array
    {
        $today = Today::date();
        $counts = [];
        $changed = 0;

        $items = ScheduleItem::query()
            ->where('applies_to', $template->applies_to)
            ->where('schedule_template_id', '!=', $template->id)
            ->whereNotNull('schedule_template_id')
            ->whereHas('template', fn ($q) => $q->where('applies_to', $template->applies_to))
            ->with(['mother', 'pregnancy', 'baby'])
            ->get()
            ->groupBy(fn (ScheduleItem $item) => $item->subject_type.':'.$item->subject_id.':'.$item->pregnancy_id);

        foreach ($items as $group) {
            /** @var ScheduleItem $first */
            $first = $group->first();
            if (! $this->subjectStillOnSchedule($first)) {
                continue;
            }

            $upcoming = $group->filter(fn (ScheduleItem $item) => $item->status === ScheduleItemStatus::Upcoming);
            $clinicId = (int) $first->mother?->facility_id;
            $counts[$clinicId] = ($counts[$clinicId] ?? 0) + $upcoming->count();
            $changed += $upcoming->count();

            if ($dryRun) {
                continue;
            }

            foreach ($upcoming as $item) {
                $item->update([
                    'status' => ScheduleItemStatus::Cancelled,
                    'cancel_reason' => ScheduleCancelReason::TemplateReplaced,
                    'status_changed_at' => now(),
                ]);
            }

            $this->generateReplacementItems($template, $first, $today);
        }

        return ['changed' => $changed, 'clinics' => $counts];
    }

    public function reasonFromHook(string $reason): ScheduleCancelReason
    {
        return match ($reason) {
            'deceased', 'subject_died' => ScheduleCancelReason::SubjectDied,
            'transferred_out' => ScheduleCancelReason::TransferredOut,
            'lost_to_follow_up' => ScheduleCancelReason::LostToFollowUp,
            'consent_withdrawn' => ScheduleCancelReason::ConsentWithdrawn,
            default => ScheduleCancelReason::tryFrom($reason) ?? ScheduleCancelReason::Manual,
        };
    }

    private function refreshOne(ScheduleItem $item, CarbonImmutable $today): bool
    {
        $start = Today::parse($item->window_start);
        $end = Today::parse($item->window_end);

        if ($item->status === ScheduleItemStatus::Upcoming && $today->gte($start) && $today->lte($end)) {
            $item->update([
                'status' => ScheduleItemStatus::Due,
                'status_changed_at' => now(),
            ]);

            return true;
        }

        if (in_array($item->status, [ScheduleItemStatus::Upcoming, ScheduleItemStatus::Due], true) && $today->gt($end)) {
            $item->update([
                'status' => ScheduleItemStatus::Missed,
                'missed_on' => $end->addDay()->toDateString(),
                'status_changed_at' => now(),
            ]);
            event(new ScheduleItemMissed($item->id));

            return true;
        }

        return false;
    }

    private function cancelPastCatchUp(CarbonImmutable $today): void
    {
        ScheduleItem::query()
            ->where('event_type', ScheduleEventType::VaccineDose)
            ->whereIn('status', [ScheduleItemStatus::Upcoming, ScheduleItemStatus::Due, ScheduleItemStatus::Missed])
            ->with(['baby', 'vaccine', 'templateItem.vaccine'])
            ->orderBy('id')
            ->chunkById(500, function ($items) use ($today): void {
                foreach ($items as $item) {
                    $templateItem = $item->templateItem;
                    if ($templateItem && $this->generator->pastCatchUpAge($item->baby, $templateItem, $today)) {
                        $item->update([
                            'status' => ScheduleItemStatus::Cancelled,
                            'cancel_reason' => ScheduleCancelReason::PastCatchUpAge,
                            'status_changed_at' => now(),
                        ]);
                        app(FollowupService::class)->resolveForItem($item->fresh(), 'cancelled');
                    }
                }
            });
    }

    private function complete(ScheduleItem $item, ScheduleCompletedBy $by, string $on, ?int $vaccinationId = null): ScheduleItem
    {
        $late = Carbon::parse($on)->gt($item->window_end) || $item->status === ScheduleItemStatus::Missed;

        $item->update([
            'status' => ScheduleItemStatus::Completed,
            'completed_by' => $by,
            'completed_on' => $on,
            'completed_vaccination_id' => $vaccinationId,
            'completed_late' => $late,
            'status_changed_at' => now(),
        ]);

        app(FollowupService::class)->resolveForItem($item->fresh(), 'completed');

        return $item->fresh();
    }

    private function reopen(ScheduleItem $item): void
    {
        $status = $this->statusFromDates(
            Today::parse($item->window_start),
            Today::parse($item->window_end),
        );

        $item->update([
            'status' => $status,
            'completed_by' => null,
            'completed_on' => null,
            'completed_visit_id' => null,
            'completed_vaccination_id' => null,
            'completed_late' => false,
            'missed_on' => $status === ScheduleItemStatus::Missed ? ($item->missed_on ?? Today::parse($item->window_end)->addDay()->toDateString()) : $item->missed_on,
            'status_changed_at' => now(),
        ]);
    }

    private function recalculateItem(ScheduleItem $item, Pregnancy $pregnancy, ?Baby $baby): void
    {
        $templateItem = $item->templateItem;
        if (! $templateItem) {
            return;
        }

        $anchor = $this->generator->anchorDate($templateItem->anchor, $pregnancy, $baby);
        if (! $anchor) {
            return;
        }

        [$due, $start, $end] = $this->generator->datesFor($templateItem, $anchor);
        $today = Today::date();
        $old = [
            'due_date' => $item->due_date?->toDateString(),
            'window_start' => $item->window_start?->toDateString(),
            'window_end' => $item->window_end?->toDateString(),
            'status' => $item->status->value,
        ];

        if ($end->lt($today) && $item->status !== ScheduleItemStatus::Missed) {
            $item->update([
                'status' => ScheduleItemStatus::Cancelled,
                'cancel_reason' => ScheduleCancelReason::Recalculated,
                'status_changed_at' => now(),
            ]);
            $this->audit->write(AuditAction::Updated, $item, $old, [
                'due_date' => $due->toDateString(),
                'window_start' => $start->toDateString(),
                'window_end' => $end->toDateString(),
                'status' => ScheduleItemStatus::Cancelled->value,
            ]);

            return;
        }

        $status = $this->statusFromDates($start, $end, $today);
        $missedOn = $item->missed_on;
        if ($item->status === ScheduleItemStatus::Missed && $status === ScheduleItemStatus::Due) {
            $missedOn = null;
        } elseif ($status === ScheduleItemStatus::Missed && ! $missedOn) {
            $missedOn = $end->addDay()->toDateString();
        }

        $item->update([
            'anchor_date' => $anchor->toDateString(),
            'due_date' => $due->toDateString(),
            'window_start' => $start->toDateString(),
            'window_end' => $end->toDateString(),
            'status' => $status,
            'missed_on' => $missedOn,
            'status_changed_at' => now(),
        ]);

        $this->audit->write(AuditAction::Updated, $item, $old, [
            'due_date' => $due->toDateString(),
            'window_start' => $start->toDateString(),
            'window_end' => $end->toDateString(),
            'status' => $status->value,
        ]);
    }

    private function addRiskItems(Pregnancy $pregnancy, ScheduleCondition $condition, CarbonImmutable $today): void
    {
        $applies = $pregnancy->status === PregnancyStatus::Delivered
            ? ScheduleAppliesTo::PostnatalMother
            : ScheduleAppliesTo::Pregnancy;
        $template = $this->generator->usableTemplate($applies);
        if (! $template) {
            return;
        }

        foreach ($template->items()->where('is_active', true)->where('condition', $condition)->get() as $item) {
            $anchor = $this->generator->anchorDate($item->anchor, $pregnancy->loadMissing('delivery'), null);
            if (! $anchor) {
                continue;
            }
            [, , $end] = $this->generator->datesFor($item, $anchor);
            if ($end->lt($today)) {
                continue;
            }
        }

        $this->generator->forPregnancy($pregnancy->fresh(['mother']));
        if ($pregnancy->status === PregnancyStatus::Delivered) {
            $this->generator->forPostnatal($pregnancy->fresh(['mother', 'delivery']));
        }
    }

    /**
     * @param  Builder<ScheduleItem>  $query
     */
    private function cancelOpen($query, ScheduleCancelReason $reason): void
    {
        $query->get()->each(function (ScheduleItem $item) use ($reason): void {
            $item->update([
                'status' => ScheduleItemStatus::Cancelled,
                'cancel_reason' => $reason,
                'status_changed_at' => now(),
            ]);
            app(FollowupService::class)->resolveForItem($item->fresh(), 'cancelled');
        });
    }

    private function subjectStillOnSchedule(ScheduleItem $item): bool
    {
        if ($item->applies_to === ScheduleAppliesTo::Pregnancy) {
            return $item->pregnancy?->status === PregnancyStatus::Active;
        }

        if ($item->applies_to === ScheduleAppliesTo::PostnatalMother) {
            return in_array($item->pregnancy?->status, [PregnancyStatus::Delivered, PregnancyStatus::EndedEarly], true)
                && $item->mother?->status->value !== 'deceased';
        }

        return $item->baby && $item->baby->isLiveBirth() && $item->baby->status->value === 'alive';
    }

    private function generateReplacementItems(ScheduleTemplate $template, ScheduleItem $sample, CarbonImmutable $today): void
    {
        $pregnancy = $sample->pregnancy;
        $baby = $sample->baby;

        foreach ($template->items()->where('is_active', true)->get() as $templateItem) {
            $anchor = $this->generator->anchorDate($templateItem->anchor, $pregnancy, $baby);
            if (! $anchor) {
                continue;
            }
            [$due, $start, $end] = $this->generator->datesFor($templateItem, $anchor);
            if ($end->lt($today)) {
                continue;
            }

            $exists = ScheduleItem::query()
                ->where('subject_type', $sample->subject_type)
                ->where('subject_id', $sample->subject_id)
                ->where('event_type', $templateItem->event_type)
                ->where('label', $templateItem->label)
                ->whereIn('status', [ScheduleItemStatus::Due, ScheduleItemStatus::Missed, ScheduleItemStatus::Completed, ScheduleItemStatus::Upcoming])
                ->exists();

            if ($exists) {
                continue;
            }

            ScheduleItem::query()->create([
                'subject_type' => $sample->subject_type,
                'subject_id' => $sample->subject_id,
                'mother_id' => $sample->mother_id,
                'pregnancy_id' => $sample->pregnancy_id,
                'baby_id' => $sample->baby_id,
                'applies_to' => $template->applies_to,
                'schedule_template_id' => $template->id,
                'schedule_template_item_id' => $templateItem->id,
                'event_type' => $templateItem->event_type,
                'label' => $templateItem->label,
                'vaccine_id' => $templateItem->vaccine_id,
                'dose_number' => $templateItem->dose_number,
                'condition' => $templateItem->condition,
                'send_reminder' => $templateItem->send_reminder,
                'anchor_date' => $anchor->toDateString(),
                'due_date' => $due->toDateString(),
                'window_start' => $start->toDateString(),
                'window_end' => $end->toDateString(),
                'is_manual' => false,
                'status' => $this->statusFromDates($start, $end, $today),
                'status_changed_at' => now(),
                'completed_late' => false,
            ]);
        }

        if ($pregnancy && $template->applies_to === ScheduleAppliesTo::Pregnancy) {
            $pregnancy->update(['schedule_template_id' => $template->id]);
        }
    }
}
