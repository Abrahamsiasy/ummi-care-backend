<?php

namespace App\Services;

use App\Enums\AttendantType;
use App\Enums\BabyStatus;
use App\Enums\BirthOutcome;
use App\Enums\DeliveryPlaceType;
use App\Enums\DocumentVerificationStatus;
use App\Enums\FollowupStatus;
use App\Enums\MotherStatus;
use App\Enums\PregnancyStatus;
use App\Enums\ReferralStatus;
use App\Enums\ScheduleEventType;
use App\Enums\ScheduleItemStatus;
use App\Enums\SmsStatus;
use App\Models\HealthCondition;
use App\Models\LabResult;
use App\Models\Medication;
use App\Models\StaffDocument;
use App\Models\User;
use App\Services\Access\ScopeResolver;
use App\Support\DashboardFilters;
use App\Support\Today;
use Illuminate\Support\Facades\Cache;

class DashboardKpiService
{
    public function __construct(
        private DashboardScope $scope,
        private ReportPrivacy $privacy,
        private ScopeResolver $staffScope,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function cards(User $user, DashboardFilters $filters): array
    {
        $key = 'dashboard.kpis.'.$this->scope->scopeHash($user, $filters);

        $cards = Cache::remember($key, 600, fn () => $this->compute($user, $filters));

        return $this->present($user, $cards);
    }

    /**
     * @return array<string, mixed>
     */
    public function compute(User $user, DashboardFilters $filters): array
    {
        $today = Today::date();
        $yearAgo = $today->subYear()->toDateString();

        $mothers = $this->scope->mothers($user, $filters);
        $underFollowUp = (clone $mothers)
            ->where('status', MotherStatus::Active)
            ->where(function ($query) use ($yearAgo): void {
                $query->whereHas('pregnancies', fn ($pregnancy) => $pregnancy->where('status', PregnancyStatus::Active))
                    ->orWhereHas('babies', function ($baby) use ($yearAgo): void {
                        $baby->where('birth_outcome', BirthOutcome::LiveBirth)
                            ->where('status', BabyStatus::Alive)
                            ->whereDate('birth_date', '>=', $yearAgo);
                    });
            })
            ->count();

        $newRegistrations = (clone $mothers)
            ->whereDate('registration_date', '>=', $filters->from)
            ->whereDate('registration_date', '<=', $filters->to)
            ->count();

        $newPregnancies = $this->scope->pregnancies($user, $filters)
            ->whereDate('created_at', '>=', $filters->from)
            ->whereDate('created_at', '<=', $filters->to);
        $pregnancyCount = (clone $newPregnancies)->count();
        $firstTrimester = (clone $newPregnancies)->where('gestation_weeks_at_registration', '<', 13)->count();
        $firstTrimesterShare = $pregnancyCount > 0 ? round(($firstTrimester / $pregnancyCount) * 100, 1) : 0.0;

        $items = $this->scope->scheduleItems($user, $filters);
        $dueThisWeek = (clone $items)
            ->where('status', ScheduleItemStatus::Due)
            ->whereDate('window_end', '>=', $today->toDateString())
            ->whereDate('window_end', '<=', $today->addDays(6)->toDateString())
            ->count();
        $missedOpen = (clone $items)->where('status', ScheduleItemStatus::Missed)->count();

        $ended = (clone $items)
            ->whereDate('window_end', '>=', $filters->from)
            ->whereDate('window_end', '<=', $filters->to)
            ->where('status', '!=', ScheduleItemStatus::Cancelled);
        $endedCount = (clone $ended)->count();
        $onTime = (clone $ended)
            ->where('status', ScheduleItemStatus::Completed)
            ->where('completed_late', false)
            ->count();
        $onTimeRate = $endedCount > 0 ? round(($onTime / $endedCount) * 100, 1) : 0.0;

        $highRisk = (clone $mothers)->where('is_high_risk', true)->count();

        $deliveries = $this->scope->deliveries($user, $filters)
            ->whereDate('delivery_date', '>=', $filters->from)
            ->whereDate('delivery_date', '<=', $filters->to);
        $deliveryRows = (clone $deliveries)->get(['place_type', 'attendant_type']);
        $placeFacility = $deliveryRows->filter(fn ($row) => $row->place_type === DeliveryPlaceType::Facility)->count();
        $placeHome = $deliveryRows->filter(fn ($row) => $row->place_type === DeliveryPlaceType::Home)->count();
        $placeOther = $deliveryRows->count() - $placeFacility - $placeHome;
        $skilled = $deliveryRows->filter(fn ($row) => in_array($row->attendant_type, [AttendantType::ProjectMidwife, AttendantType::OtherSkilled], true))->count();
        $notSkilled = $deliveryRows->filter(fn ($row) => in_array($row->attendant_type, [
            AttendantType::TraditionalBirthAttendant,
            AttendantType::FamilyMember,
            AttendantType::None,
        ], true))->count();
        $unknownAttendant = $deliveryRows->filter(fn ($row) => $row->attendant_type === AttendantType::Unknown)->count();

        $babiesFollowUp = $this->scope->babies($user, $filters)
            ->where('birth_outcome', BirthOutcome::LiveBirth)
            ->where('status', BabyStatus::Alive)
            ->count();
        $vaccinesOverdue = (clone $items)
            ->where('event_type', ScheduleEventType::VaccineDose)
            ->where('status', ScheduleItemStatus::Missed)
            ->count();

        $referrals = $this->scope->referrals($user, $filters);
        $openReferrals = (clone $referrals)->where('status', ReferralStatus::Referred)->count();
        $overdueReferrals = (clone $referrals)
            ->where('status', ReferralStatus::Referred)
            ->whereDate('follow_up_due_date', '<', $today->toDateString())
            ->count();

        $openFollowups = $this->scope->followups($user, $filters)
            ->where('status', FollowupStatus::Open)
            ->count();

        $sms = $this->scope->sms($user, $filters)
            ->whereDate('created_at', '>=', $filters->from)
            ->whereDate('created_at', '<=', $filters->to)
            ->get(['status', 'cost']);
        $smsSent = $sms->filter(fn ($row) => in_array($row->status, [SmsStatus::Sent, SmsStatus::Delivered], true))->count();
        $smsDelivered = $sms->filter(fn ($row) => $row->status === SmsStatus::Delivered)->count();
        $smsFailed = $sms->filter(fn ($row) => $row->status === SmsStatus::Failed)->count();
        $smsCost = number_format((float) $sms->sum('cost'), 4, '.', '');

        $staffExpiring = $this->staffDocumentsExpiring($user);

        $restricted = $this->restrictedCounts($user, $filters);

        return [
            'mothers_under_follow_up' => $underFollowUp,
            'new_registrations' => $newRegistrations,
            'first_trimester_share' => $firstTrimesterShare,
            'first_trimester_count' => $firstTrimester,
            'new_pregnancies' => $pregnancyCount,
            'visits_due_this_week' => $dueThisWeek,
            'visits_missed_open' => $missedOpen,
            'on_time_visit_rate' => $onTimeRate,
            'on_time_visits' => $onTime,
            'windows_ended' => $endedCount,
            'high_risk_mothers' => $highRisk,
            'deliveries' => $deliveryRows->count(),
            'deliveries_facility' => $placeFacility,
            'deliveries_home' => $placeHome,
            'deliveries_other' => $placeOther,
            'deliveries_skilled' => $skilled,
            'deliveries_not_skilled' => $notSkilled,
            'deliveries_unknown_attendant' => $unknownAttendant,
            'babies_under_follow_up' => $babiesFollowUp,
            'vaccine_doses_overdue' => $vaccinesOverdue,
            'open_referrals' => $openReferrals,
            'overdue_referrals' => $overdueReferrals,
            'open_followups' => $openFollowups,
            'sms_sent' => $smsSent,
            'sms_delivered' => $smsDelivered,
            'sms_failed' => $smsFailed,
            'sms_cost' => $smsCost,
            'staff_documents_expiring' => $staffExpiring,
            'restricted_conditions' => $restricted['conditions'],
            'restricted_labs' => $restricted['labs'],
            'restricted_medications' => $restricted['medications'],
        ];
    }

    /**
     * @param  array<string, mixed>  $cards
     * @return array<string, mixed>
     */
    private function present(User $user, array $cards): array
    {
        $countKeys = [
            'mothers_under_follow_up', 'new_registrations', 'first_trimester_count', 'new_pregnancies',
            'visits_due_this_week', 'visits_missed_open', 'on_time_visits', 'windows_ended',
            'high_risk_mothers', 'deliveries', 'deliveries_facility', 'deliveries_home', 'deliveries_other',
            'deliveries_skilled', 'deliveries_not_skilled', 'deliveries_unknown_attendant',
            'babies_under_follow_up', 'vaccine_doses_overdue', 'open_referrals', 'overdue_referrals',
            'open_followups', 'sms_sent', 'sms_delivered', 'sms_failed', 'staff_documents_expiring',
        ];

        $cards = $this->privacy->suppressRow($user, $cards, $countKeys);

        if ($this->privacy->hideRestricted($user)) {
            unset($cards['restricted_conditions'], $cards['restricted_labs'], $cards['restricted_medications']);
        } else {
            $cards = $this->privacy->suppressRow($user, $cards, [
                'restricted_conditions', 'restricted_labs', 'restricted_medications',
            ]);
        }

        return $cards;
    }

    private function staffDocumentsExpiring(User $user): ?int
    {
        if (! $user->can('staff_documents.verify') && ! $user->can('users.view')) {
            return null;
        }

        return StaffDocument::query()
            ->with('profile.user')
            ->whereNotNull('expiry_date')
            ->where(function ($query): void {
                $query->whereDate('expiry_date', '<=', now()->addDays(60))
                    ->orWhere('verification_status', DocumentVerificationStatus::Expired);
            })
            ->get()
            ->filter(fn (StaffDocument $document) => $document->profile?->user && $this->staffScope->canSeeStaff($user, $document->profile->user))
            ->count();
    }

    /**
     * @return array{conditions: int, labs: int, medications: int}
     */
    private function restrictedCounts(User $user, DashboardFilters $filters): array
    {
        $motherIds = $this->scope->mothers($user, $filters)->pluck('id');

        return [
            'conditions' => HealthCondition::query()
                ->where('is_restricted', true)
                ->where('subject_type', 'mother')
                ->whereIn('subject_id', $motherIds ?: [0])
                ->count(),
            'labs' => LabResult::query()
                ->where('is_restricted', true)
                ->where('subject_type', 'mother')
                ->whereIn('subject_id', $motherIds ?: [0])
                ->count(),
            'medications' => Medication::query()
                ->where('is_restricted', true)
                ->where('subject_type', 'mother')
                ->whereIn('subject_id', $motherIds ?: [0])
                ->count(),
        ];
    }
}
