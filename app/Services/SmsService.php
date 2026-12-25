<?php

namespace App\Services;

use App\Enums\BabyStatus;
use App\Enums\BirthOutcome;
use App\Enums\ContentStatus;
use App\Enums\MessageTemplateKey;
use App\Enums\MotherStatus;
use App\Enums\PhoneOwner;
use App\Enums\PhoneType;
use App\Enums\PregnancyStatus;
use App\Enums\ScheduleEventType;
use App\Enums\ScheduleItemStatus;
use App\Enums\SmsRecipientType;
use App\Enums\SmsStatus;
use App\Enums\SmsType;
use App\Enums\TipAudience;
use App\Exceptions\DomainException;
use App\Models\Baby;
use App\Models\Delivery;
use App\Models\Language;
use App\Models\MessageTemplate;
use App\Models\Mother;
use App\Models\Pregnancy;
use App\Models\ScheduleItem;
use App\Models\SmsMessage;
use App\Models\User;
use App\Models\WeeklyTip;
use App\Support\Phone;
use App\Support\SmsParts;
use App\Support\Today;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

class SmsService
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function queue(
        Mother $mother,
        SmsType $type,
        string $dedupeKey,
        array $context = [],
        ?Carbon $scheduledFor = null,
        ?User $by = null,
        bool $requireTip = false,
    ): ?SmsMessage {
        $existing = SmsMessage::query()->where('dedupe_key', $dedupeKey)->first();
        if ($existing) {
            return $existing;
        }

        $baby = $context['baby'] ?? null;
        $item = $context['schedule_item'] ?? null;
        $template = $context['template'] ?? null;
        $tip = $context['tip'] ?? null;
        $bypassConsent = (bool) ($context['bypass_consent'] ?? false);
        $bypassDailyLimit = (bool) ($context['bypass_daily_limit'] ?? false) || ! $type->countsTowardDailyLimit();

        if ($requireTip && ! $tip instanceof WeeklyTip) {
            $tip = $this->findTip(
                $context['audience'] ?? TipAudience::Pregnancy,
                (int) ($context['week'] ?? 0),
                $mother,
            );
            if (! $tip) {
                return null;
            }
        }

        $phone = Phone::normalise($mother->phone) ?? '';
        $language = $this->resolveLanguage($mother, $type, $template, $tip);
        $rendered = $this->renderFor($mother, $type, $item, $baby, $template, $tip, $language);
        $scheduled = $this->intoSendWindow($scheduledFor ?? now());

        $message = SmsMessage::query()->create([
            'mother_id' => $mother->id,
            'baby_id' => $baby?->id,
            'recipient_type' => SmsRecipientType::Mother,
            'phone' => $phone,
            'language_code' => $language['code'],
            'message_type' => $type,
            'message_template_id' => $rendered['template']?->id,
            'weekly_tip_id' => $rendered['tip']?->id,
            'schedule_item_id' => $item?->id,
            'dedupe_key' => $dedupeKey,
            'body' => $rendered['body'],
            'parts_count' => SmsParts::count($rendered['body']),
            'scheduled_for' => $scheduled,
            'status' => SmsStatus::Queued,
            'attempts' => 0,
            'created_by' => $by?->id,
        ]);

        $reason = $this->firstFailure($message->fresh(['mother', 'baby', 'scheduleItem']), $bypassConsent, $bypassDailyLimit, false);
        if ($reason !== null) {
            $message->update([
                'status' => SmsStatus::Skipped,
                'skip_reason' => $reason,
            ]);
        }

        return $message->fresh();
    }

    public function queueRemindersForToday(): int
    {
        $today = Today::date();
        $days = Settings::get('sms.reminder_days_before', [2]);
        if (! is_array($days)) {
            $days = [2];
        }

        $created = 0;
        foreach ($days as $n) {
            $n = (int) $n;
            $due = $today->addDays($n)->toDateString();
            ScheduleItem::query()
                ->where('send_reminder', true)
                ->whereDate('due_date', $due)
                ->whereIn('status', [ScheduleItemStatus::Upcoming, ScheduleItemStatus::Due])
                ->with(['mother.facility', 'mother.primaryMidwife', 'baby'])
                ->orderBy('id')
                ->each(function (ScheduleItem $item) use ($n, &$created): void {
                    $type = $this->reminderType($item);
                    $message = $this->queue(
                        $item->mother,
                        $type,
                        'reminder:'.$item->id.':'.$n,
                        ['schedule_item' => $item, 'baby' => $item->baby],
                    );
                    if ($message?->wasRecentlyCreated) {
                        $created++;
                    }
                });
        }

        return $created;
    }

    public function queueMissedVisit(ScheduleItem $item): ?SmsMessage
    {
        $item->loadMissing(['mother.facility', 'mother.primaryMidwife', 'baby']);
        $missedOn = $item->missed_on?->toDateString() ?? Today::date()->toDateString();
        $after = (int) Settings::get('sms.missed_visit_after_days', 1);
        $when = Today::parse($missedOn)->addDays($after)->setTime(8, 0);

        return $this->queue(
            $item->mother,
            SmsType::MissedVisit,
            'missed:'.$item->id,
            ['schedule_item' => $item, 'baby' => $item->baby],
            Carbon::parse($when->toDateTimeString(), config('app.display_timezone')),
        );
    }

    public function queueRegistrationWelcome(Pregnancy $pregnancy): ?SmsMessage
    {
        $pregnancy->loadMissing('mother.facility', 'mother.primaryMidwife');

        return $this->queue(
            $pregnancy->mother,
            SmsType::RegistrationWelcome,
            'welcome:'.$pregnancy->id,
        );
    }

    public function queueBabyWelcome(Baby $baby): ?SmsMessage
    {
        $baby->loadMissing(['mother.facility', 'mother.primaryMidwife', 'delivery.babies']);
        $delivery = $baby->delivery;
        if (! $delivery) {
            return null;
        }

        $blocked = $delivery->babies->contains(function (Baby $row): bool {
            return $row->birth_outcome === BirthOutcome::Stillbirth
                || $row->status === BabyStatus::Died;
        });
        if ($blocked) {
            return null;
        }

        return $this->queue(
            $baby->mother,
            SmsType::BabyWelcome,
            'baby_welcome:'.$delivery->id,
            ['baby' => $baby],
        );
    }

    public function queueWeeklyTips(): int
    {
        $today = Today::date();
        $created = 0;
        $fromWeek = (int) Settings::get('sms.tips_pregnancy_from_week', 12);
        $toBabyWeek = (int) Settings::get('sms.tips_baby_to_week', 52);

        Mother::query()
            ->where('status', MotherStatus::Active)
            ->with(['activePregnancy', 'babies', 'facility', 'primaryMidwife'])
            ->orderBy('id')
            ->each(function (Mother $mother) use ($fromWeek, $toBabyWeek, $today, &$created): void {
                $pregnancy = $mother->activePregnancy;
                if ($pregnancy && $pregnancy->status === PregnancyStatus::Active) {
                    $week = $this->pregnancyWeek($pregnancy);
                    if ($week >= $fromWeek) {
                        $message = $this->queue(
                            $mother,
                            SmsType::WeeklyTip,
                            'tip:'.$mother->id.':pregnancy:'.$week,
                            ['audience' => TipAudience::Pregnancy, 'week' => $week],
                            requireTip: true,
                        );
                        if ($message?->wasRecentlyCreated) {
                            $created++;
                        }
                    }
                }

                foreach ($mother->babies as $baby) {
                    if ($baby->status !== BabyStatus::Alive || $baby->birth_outcome !== BirthOutcome::LiveBirth) {
                        continue;
                    }
                    $week = intdiv(max(0, $baby->ageDays($today)), 7);
                    if ($week > $toBabyWeek) {
                        continue;
                    }
                    $message = $this->queue(
                        $mother,
                        SmsType::WeeklyTip,
                        'tip:'.$mother->id.':baby:'.$week,
                        ['audience' => TipAudience::Baby, 'week' => $week, 'baby' => $baby],
                        requireTip: true,
                    );
                    if ($message?->wasRecentlyCreated) {
                        $created++;
                    }
                }
            });

        return $created;
    }

    public function queueManual(Mother $mother, MessageTemplate $template, User $by): SmsMessage
    {
        if ($template->status !== ContentStatus::Approved) {
            throw new DomainException(__('sms.template_not_approved'));
        }

        $type = SmsType::tryFrom(str_replace('_generic', '', $template->key->value)) ?? SmsType::Manual;

        $message = $this->queue(
            $mother,
            SmsType::Manual,
            'manual:'.$mother->id.':'.$template->id.':'.now()->timestamp,
            ['template' => $template, 'manual_type' => $type],
            by: $by,
        );

        if (! $message) {
            throw new DomainException(__('sms.cannot_queue'));
        }

        return $message;
    }

    public function queueOptOutConfirmation(Mother $mother): ?SmsMessage
    {
        return $this->queue(
            $mother,
            SmsType::OptOutConfirmation,
            'opt_out:'.$mother->id.':'.Today::date()->toDateString(),
            [
                'bypass_consent' => true,
                'bypass_daily_limit' => true,
            ],
        );
    }

    public function cancelQueuedForMother(Mother $mother): void
    {
        SmsMessage::query()
            ->where('mother_id', $mother->id)
            ->where('status', SmsStatus::Queued)
            ->update(['status' => SmsStatus::Cancelled]);
    }

    public function cancelQueuedForDelivery(Delivery $delivery): void
    {
        $babyIds = $delivery->babies()->pluck('id');

        SmsMessage::query()
            ->where('status', SmsStatus::Queued)
            ->where(function ($query) use ($delivery, $babyIds): void {
                $query->where('mother_id', $delivery->mother_id)
                    ->orWhereIn('baby_id', $babyIds);
            })
            ->update(['status' => SmsStatus::Cancelled]);
    }

    public function firstFailure(SmsMessage $message, bool $bypassConsent = false, bool $bypassDailyLimit = false, bool $forSend = false): ?string
    {
        $mother = $message->mother()->with(['babies'])->first() ?? $message->mother;
        $type = $message->message_type;

        if (! Settings::get('sms.enabled')) {
            return 'sms_disabled';
        }

        if ($mother->status !== MotherStatus::Active) {
            return 'subject_inactive';
        }

        if ($message->baby_id) {
            $baby = $message->baby ?? Baby::query()->find($message->baby_id);
            if (! $baby || $baby->status !== BabyStatus::Alive) {
                return 'subject_inactive';
            }
        }

        if ($message->schedule_item_id) {
            $item = $message->scheduleItem ?? ScheduleItem::query()->find($message->schedule_item_id);
            if (! $item) {
                return 'item_no_longer_open';
            }
            $ok = $type === SmsType::MissedVisit
                ? $item->status === ScheduleItemStatus::Missed
                : in_array($item->status, [ScheduleItemStatus::Upcoming, ScheduleItemStatus::Due], true);
            if (! $ok) {
                return 'item_no_longer_open';
            }
        }

        if (! $bypassConsent && $type !== SmsType::OptOutConfirmation && ! $mother->hasSmsConsent()) {
            return 'no_consent';
        }

        $phone = Phone::normalise($mother->phone);
        if ($phone === null || $mother->phone_type === PhoneType::None) {
            return 'no_phone';
        }

        if ($type === SmsType::WeeklyTip) {
            $tip = $message->weekly_tip_id ? WeeklyTip::query()->find($message->weekly_tip_id) : null;
            if (! $tip || $tip->status !== ContentStatus::Approved) {
                $tip = $this->findTip($tip?->audience ?? TipAudience::Pregnancy, (int) ($tip?->week_number ?? 0), $mother);
            }
            if (! $tip) {
                return 'language_missing';
            }
        } elseif ($type === SmsType::Manual) {
            $template = $message->message_template_id ? MessageTemplate::query()->find($message->message_template_id) : null;
            if (! $template || $template->status !== ContentStatus::Approved) {
                return 'language_missing';
            }
        } else {
            $template = $this->findTemplate($this->templateKeyFor($mother, $type), $mother);
            if (! $template) {
                return 'language_missing';
            }
        }

        if (! $bypassDailyLimit && $type->countsTowardDailyLimit() && $this->dailyCount($mother, $forSend ? $message->id : null) >= (int) Settings::get('sms.max_per_mother_per_day', 2)) {
            return 'daily_limit';
        }

        return null;
    }

    public function refreshBody(SmsMessage $message): SmsMessage
    {
        $mother = $message->mother()->with(['facility', 'primaryMidwife'])->first();
        $rendered = $this->renderFor(
            $mother,
            $message->message_type,
            $message->scheduleItem,
            $message->baby,
            $message->template,
            $message->weeklyTip,
            ['code' => $message->language_code],
        );

        $message->update([
            'body' => $rendered['body'],
            'parts_count' => SmsParts::count($rendered['body']),
            'message_template_id' => $rendered['template']?->id ?? $message->message_template_id,
            'weekly_tip_id' => $rendered['tip']?->id ?? $message->weekly_tip_id,
            'language_code' => $rendered['language'] ?? $message->language_code,
            'phone' => Phone::normalise($mother->phone) ?? $message->phone,
        ]);

        return $message->fresh();
    }

    public function intoSendWindow(Carbon|\DateTimeInterface|string $when): CarbonImmutable
    {
        $timezone = (string) config('app.display_timezone', 'Africa/Juba');
        $local = CarbonImmutable::parse($when)->timezone($timezone);
        $start = (string) Settings::get('sms.send_window_start', '08:00');
        $end = (string) Settings::get('sms.send_window_end', '19:00');
        [$startHour, $startMinute] = array_map('intval', explode(':', $start));
        [$endHour, $endMinute] = array_map('intval', explode(':', $end));
        $windowStart = $local->setTime($startHour, $startMinute);
        $windowEnd = $local->setTime($endHour, $endMinute);

        if ($local->lt($windowStart)) {
            return $windowStart->utc();
        }
        if ($local->greaterThanOrEqualTo($windowEnd)) {
            return $windowStart->addDay()->utc();
        }

        return $local->utc();
    }

    public function isInsideSendWindow(?CarbonImmutable $now = null): bool
    {
        $timezone = (string) config('app.display_timezone', 'Africa/Juba');
        $local = ($now ?? CarbonImmutable::now('UTC'))->timezone($timezone);
        $start = (string) Settings::get('sms.send_window_start', '08:00');
        $end = (string) Settings::get('sms.send_window_end', '19:00');
        [$startHour, $startMinute] = array_map('intval', explode(':', $start));
        [$endHour, $endMinute] = array_map('intval', explode(':', $end));
        $windowStart = $local->setTime($startHour, $startMinute);
        $windowEnd = $local->setTime($endHour, $endMinute);

        return $local->greaterThanOrEqualTo($windowStart) && $local->lt($windowEnd);
    }

    public function reminderType(ScheduleItem $item): SmsType
    {
        return match ($item->event_type) {
            ScheduleEventType::VaccineDose => SmsType::VaccineReminder,
            ScheduleEventType::DeliveryDue => SmsType::DeliveryDueReminder,
            default => SmsType::VisitReminder,
        };
    }

    public function pregnancyWeek(Pregnancy $pregnancy): int
    {
        $start = Today::parse($pregnancy->edd_date)->subDays(280);
        $days = max(0, (int) $start->diffInDays(Today::date(), false));

        return intdiv($days, 7);
    }

    /**
     * @return array{sent: int, delivered: int, failed: int, skipped: int, queued: int, cancelled: int, cost: string, parts: int}
     */
    public function dailyTotals(?string $date = null): array
    {
        $day = $date ? Today::parse($date) : Today::date();
        $timezone = (string) config('app.display_timezone', 'Africa/Juba');
        $start = $day->timezone($timezone)->startOfDay()->utc();
        $end = $day->timezone($timezone)->endOfDay()->utc();

        $rows = SmsMessage::query()
            ->whereBetween('created_at', [$start, $end])
            ->get();

        return [
            'sent' => $rows->where('status', SmsStatus::Sent)->count() + $rows->where('status', SmsStatus::Delivered)->count(),
            'delivered' => $rows->where('status', SmsStatus::Delivered)->count(),
            'failed' => $rows->where('status', SmsStatus::Failed)->count(),
            'skipped' => $rows->where('status', SmsStatus::Skipped)->count(),
            'queued' => $rows->where('status', SmsStatus::Queued)->count(),
            'cancelled' => $rows->where('status', SmsStatus::Cancelled)->count(),
            'cost' => number_format((float) $rows->sum('cost'), 4, '.', ''),
            'parts' => (int) $rows->sum('parts_count'),
        ];
    }

    private function dailyCount(Mother $mother, ?int $exceptId = null): int
    {
        $timezone = (string) config('app.display_timezone', 'Africa/Juba');
        $start = Today::date()->timezone($timezone)->startOfDay()->utc();
        $end = Today::date()->timezone($timezone)->endOfDay()->utc();

        return SmsMessage::query()
            ->where('mother_id', $mother->id)
            ->whereBetween('created_at', [$start, $end])
            ->whereIn('status', [SmsStatus::Queued, SmsStatus::Sent, SmsStatus::Delivered])
            ->whereNotIn('message_type', [SmsType::RegistrationWelcome, SmsType::BabyWelcome])
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->count();
    }

    /**
     * @return array{code: string}
     */
    private function resolveLanguage(Mother $mother, SmsType $type, mixed $template, mixed $tip): array
    {
        if ($template instanceof MessageTemplate) {
            return ['code' => $template->language_code];
        }
        if ($tip instanceof WeeklyTip) {
            return ['code' => $tip->language_code];
        }

        $preferred = $mother->preferred_language_code ?: 'en';
        $language = Language::query()->where('code', $preferred)->first();
        if ($language?->sms_enabled) {
            return ['code' => $preferred];
        }

        if (Settings::get('sms.fallback_to_english', true)) {
            return ['code' => 'en'];
        }

        return ['code' => $preferred];
    }

    /**
     * @param  array{code: string}  $language
     * @return array{body: string, template: ?MessageTemplate, tip: ?WeeklyTip, language: string}
     */
    private function renderFor(
        Mother $mother,
        SmsType $type,
        mixed $item,
        mixed $baby,
        mixed $template,
        mixed $tip,
        array $language,
    ): array {
        $mother->loadMissing(['facility', 'primaryMidwife']);

        if ($type === SmsType::WeeklyTip) {
            $resolvedTip = $tip instanceof WeeklyTip ? $tip : $this->findTip(
                $tip?->audience ?? TipAudience::Pregnancy,
                (int) ($tip?->week_number ?? 0),
                $mother,
            );
            $body = $resolvedTip?->body ?? '';

            return [
                'body' => $body,
                'template' => null,
                'tip' => $resolvedTip,
                'language' => $resolvedTip?->language_code ?? $language['code'],
            ];
        }

        $resolved = $template instanceof MessageTemplate
            ? $template
            : $this->findTemplate($this->templateKeyFor($mother, $type === SmsType::Manual ? SmsType::Manual : $type), $mother);

        if ($type === SmsType::Manual && $template instanceof MessageTemplate) {
            $resolved = $template;
        }

        $body = $resolved ? $this->fillPlaceholders($resolved->body, $mother, $item instanceof ScheduleItem ? $item : null, $baby instanceof Baby ? $baby : null) : '';

        return [
            'body' => $body,
            'template' => $resolved,
            'tip' => null,
            'language' => $resolved?->language_code ?? $language['code'],
        ];
    }

    private function fillPlaceholders(string $body, Mother $mother, ?ScheduleItem $item, ?Baby $baby): string
    {
        $generic = $mother->phone_owner !== null && $mother->phone_owner !== PhoneOwner::Own;

        return strtr($body, [
            '{first_name}' => $generic ? '' : $mother->first_name,
            '{visit_label}' => $item?->label ?? '',
            '{visit_date}' => $item?->due_date?->toDateString() ?? '',
            '{facility_name}' => $mother->facility?->name ?? '',
            '{midwife_name}' => $mother->primaryMidwife?->displayName() ?? '',
            '{midwife_phone}' => $mother->primaryMidwife?->phone ?? '',
            '{baby_name}' => $generic ? '' : ($baby?->displayName() ?? ''),
            '{project_phone}' => (string) Settings::get('sms.project_phone', ''),
        ]);
    }

    private function templateKeyFor(Mother $mother, SmsType $type): ?MessageTemplateKey
    {
        if ($type === SmsType::Manual || $type === SmsType::WeeklyTip) {
            return null;
        }

        $generic = $mother->phone_owner !== null && $mother->phone_owner !== PhoneOwner::Own;

        return $type->templateKey($generic);
    }

    private function findTemplate(?MessageTemplateKey $key, Mother $mother): ?MessageTemplate
    {
        if (! $key) {
            return null;
        }

        $preferred = $mother->preferred_language_code ?: 'en';
        $language = Language::query()->where('code', $preferred)->first();
        if ($language?->sms_enabled) {
            $match = $this->approvedTemplate($key, $preferred);
            if ($match) {
                return $match;
            }
        }

        if (Settings::get('sms.fallback_to_english', true)) {
            return $this->approvedTemplate($key, 'en');
        }

        return null;
    }

    private function approvedTemplate(MessageTemplateKey $key, string $language): ?MessageTemplate
    {
        return MessageTemplate::query()
            ->where('key', $key)
            ->where('language_code', $language)
            ->where('status', ContentStatus::Approved)
            ->orderByDesc('version')
            ->first();
    }

    private function findTip(TipAudience|string $audience, int $week, Mother $mother): ?WeeklyTip
    {
        $audience = $audience instanceof TipAudience ? $audience : TipAudience::from((string) $audience);
        $preferred = $mother->preferred_language_code ?: 'en';
        $language = Language::query()->where('code', $preferred)->first();
        if ($language?->sms_enabled) {
            $match = $this->approvedTip($audience, $week, $preferred);
            if ($match) {
                return $match;
            }
        }

        if (Settings::get('sms.fallback_to_english', true)) {
            return $this->approvedTip($audience, $week, 'en');
        }

        return null;
    }

    private function approvedTip(TipAudience $audience, int $week, string $language): ?WeeklyTip
    {
        return WeeklyTip::query()
            ->where('audience', $audience)
            ->where('week_number', $week)
            ->where('language_code', $language)
            ->where('status', ContentStatus::Approved)
            ->first();
    }
}
