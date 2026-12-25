<?php

namespace App\Services;

use App\Enums\FacilityStatus;
use App\Enums\ReferralOutcome;
use App\Enums\ReferralStatus;
use App\Enums\ReferralUrgency;
use App\Enums\RoleName;
use App\Enums\TransportType;
use App\Events\ReferralCreated;
use App\Exceptions\DomainException;
use App\Models\Baby;
use App\Models\Facility;
use App\Models\Mother;
use App\Models\Referral;
use App\Models\ReferralReason;
use App\Models\User;
use App\Notifications\ReferralOverdueNotification;
use App\Services\Access\ScopeResolver;
use App\Support\Today;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReferralService
{
    public function __construct(private ScopeResolver $scope) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Mother $mother, array $data, User $by, ?Baby $baby = null): Referral
    {
        if (! empty($data['uuid'])) {
            $existing = Referral::query()->where('uuid', $data['uuid'])->first();
            if ($existing) {
                return $existing;
            }
        }

        if (empty($data['to_facility_id']) && blank($data['to_other_text'] ?? null)) {
            throw new DomainException(__('visits.referral_destination_required'));
        }
        if (empty($data['referral_reason_id'])) {
            throw new DomainException(__('visits.referral_reason_required'));
        }

        $reason = ReferralReason::query()->findOrFail($data['referral_reason_id']);
        $toFacility = null;
        if (! empty($data['to_facility_id'])) {
            $toFacility = Facility::query()->findOrFail($data['to_facility_id']);
            if ($toFacility->status !== FacilityStatus::Active) {
                throw new DomainException(__('visits.referral_clinic_inactive'));
            }
        }

        $referredAt = Carbon::parse($data['referred_at'] ?? now());
        if ($referredAt->isFuture()) {
            throw new DomainException(__('visits.referred_at_future'));
        }

        $urgency = ReferralUrgency::from($data['urgency'] ?? ReferralUrgency::Routine->value);
        $dueDays = Settings::get('followup.due_days', ['emergency' => 0, 'urgent' => 1, 'routine' => 7]);
        $days = (int) ($dueDays[$urgency->value] ?? 7);
        $followUp = ! empty($data['follow_up_due_date'])
            ? Today::parse($data['follow_up_due_date'])
            : Today::parse($referredAt)->addDays($days);

        $subject = $baby ?? $mother;

        $referral = Referral::query()->create([
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->id,
            'mother_id' => $mother->id,
            'baby_id' => $baby?->id,
            'visit_id' => $data['visit_id'] ?? null,
            'from_facility_id' => $data['from_facility_id'] ?? null,
            'to_facility_id' => $toFacility?->id,
            'to_other_text' => $data['to_other_text'] ?? null,
            'referral_reason_id' => $reason->id,
            'reason_details' => $data['reason_details'] ?? null,
            'urgency' => $urgency,
            'referred_at' => $referredAt,
            'referred_by' => $by->id,
            'transport' => $data['transport'] ?? TransportType::None,
            'follow_up_due_date' => $followUp->toDateString(),
            'status' => ReferralStatus::Referred,
            'status_updated_at' => now(),
            'status_updated_by' => $by->id,
        ]);

        event(new ReferralCreated($referral->id));

        return $referral;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateStatus(Referral $referral, array $data, User $by): Referral
    {
        $to = ReferralStatus::from($data['status']);
        $from = $referral->status;

        if ($from === ReferralStatus::Arrived && $to === ReferralStatus::Referred) {
            throw new DomainException(__('visits.referral_transition_invalid'));
        }

        if ($from !== ReferralStatus::Referred && ! ($from === ReferralStatus::Arrived && $to === ReferralStatus::Arrived)) {
            throw new DomainException(__('visits.referral_transition_invalid'));
        }

        if ($from === ReferralStatus::NotArrived && $to === ReferralStatus::Referred) {
            throw new DomainException(__('visits.referral_rerefer_new_row'));
        }

        if ($to === ReferralStatus::Arrived && empty($data['confirmed_at']) && empty($data['outcome'])) {
            throw new DomainException(__('visits.confirmation_date_required'));
        }

        if (in_array($to, [ReferralStatus::NotArrived, ReferralStatus::Declined], true) && blank($data['notes'] ?? $data['outcome_notes'] ?? null)) {
            throw new DomainException(__('visits.referral_reason_notes_required'));
        }

        if ($to === ReferralStatus::Unknown) {
            $limit = Today::parse($referral->follow_up_due_date)->addDays(7);
            if (Today::date()->lte($limit)) {
                throw new DomainException(__('visits.referral_unknown_too_soon'));
            }
        }

        $confirmedAt = ! empty($data['confirmed_at']) ? Carbon::parse($data['confirmed_at']) : now();

        return DB::transaction(function () use ($referral, $data, $by, $to, $confirmedAt): Referral {
            $payload = [
                'status' => $to,
                'status_updated_at' => $confirmedAt,
                'status_updated_by' => $by->id,
                'outcome_notes' => $data['notes'] ?? $data['outcome_notes'] ?? $referral->outcome_notes,
            ];

            if ($to === ReferralStatus::Arrived && ! empty($data['outcome'])) {
                $payload['outcome'] = ReferralOutcome::from($data['outcome']);
                $payload['closed_at'] = now();
            }

            if (in_array($to, [ReferralStatus::NotArrived, ReferralStatus::Declined, ReferralStatus::Unknown], true)) {
                $payload['closed_at'] = now();
            }

            $referral->update($payload);

            return $referral->fresh();
        });
    }

    public function checkOverdue(): int
    {
        $today = Today::date()->toDateString();
        $sent = 0;

        Referral::query()
            ->with(['mother', 'referredBy'])
            ->where('status', ReferralStatus::Referred)
            ->whereDate('follow_up_due_date', '<', $today)
            ->orderBy('id')
            ->each(function (Referral $referral) use ($today, &$sent): void {
                $alreadyToday = $referral->referredBy
                    ? $referral->referredBy->notifications()
                        ->where('type', ReferralOverdueNotification::class)
                        ->whereDate('created_at', $today)
                        ->get()
                        ->contains(fn ($notification) => (int) ($notification->data['referral_id'] ?? 0) === $referral->id)
                    : false;

                $total = $referral->referredBy
                    ? $referral->referredBy->notifications()
                        ->where('type', ReferralOverdueNotification::class)
                        ->get()
                        ->filter(fn ($notification) => (int) ($notification->data['referral_id'] ?? 0) === $referral->id)
                        ->count()
                    : 0;

                if ($alreadyToday || $total >= 3) {
                    return;
                }

                $notification = new ReferralOverdueNotification($referral);
                $referral->referredBy?->notify($notification);

                $mother = $referral->mother;
                if ($mother) {
                    User::query()->role(RoleName::Supervisor->value)->get()
                        ->filter(fn (User $supervisor) => in_array($mother->facility_id, $this->scope->facilityIdsFor($supervisor) ?? [], true))
                        ->each(fn (User $supervisor) => $supervisor->notify($notification));
                }

                $sent++;
            });

        return $sent;
    }
}
