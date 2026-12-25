<?php

namespace App\Services;

use App\Enums\AttendantType;
use App\Enums\DeliveryPlaceType;
use App\Enums\ReportKey;
use App\Enums\ScheduleEventType;
use App\Enums\ScheduleItemStatus;
use App\Enums\VisitType;
use App\Models\Complication;
use App\Models\FollowupAttempt;
use App\Models\MotherMidwifeAssignment;
use App\Models\MotherRiskFactor;
use App\Models\RiskFactor;
use App\Models\User;
use App\Support\DashboardFilters;
use Illuminate\Support\Collection;

class ReportQueryService
{
    public function __construct(
        private DashboardScope $scope,
        private ReportPrivacy $privacy,
        private DashboardKpiService $kpis,
    ) {}

    /**
     * @return array{title: string, headers: list<string>, rows: list<array<string, mixed>>, chart: list<array{label: string, value: int|float|string}>}
     */
    public function run(User $user, ReportKey $key, DashboardFilters $filters): array
    {
        $report = match ($key) {
            ReportKey::FollowUp => $this->followUp($user, $filters),
            ReportKey::AncCoverage => $this->ancCoverage($user, $filters),
            ReportKey::PostnatalCoverage => $this->postnatalCoverage($user, $filters),
            ReportKey::Deliveries => $this->deliveries($user, $filters),
            ReportKey::Vaccination => $this->vaccination($user, $filters),
            ReportKey::RiskComplications => $this->riskComplications($user, $filters),
            ReportKey::Referrals => $this->referrals($user, $filters),
            ReportKey::MissedVisitReasons => $this->missedVisitReasons($user, $filters),
            ReportKey::Sms => $this->sms($user, $filters),
            ReportKey::DataQuality => $this->dataQuality($user, $filters),
            ReportKey::PartnerMonthly => $this->partnerMonthly($user, $filters),
        };

        return $report;
    }

    /**
     * @return list<array{key: string, value: string}>
     */
    public function exportRows(User $user, ReportKey $key, DashboardFilters $filters): array
    {
        $report = $this->run($user, $key, $filters);
        $rows = [];
        foreach ($report['rows'] as $row) {
            $flat = [];
            foreach ($report['headers'] as $header) {
                $flat[$header] = $row[$header] ?? '';
            }
            $rows[] = $flat;
        }

        return $rows;
    }

    /**
     * @return array{title: string, headers: list<string>, rows: list<array<string, mixed>>, chart: list<array{label: string, value: int|float|string}>}
     */
    private function followUp(User $user, DashboardFilters $filters): array
    {
        $headers = [
            __('reports.group'),
            __('reports.name'),
            __('reports.registered'),
            __('reports.due'),
            __('reports.completed_on_time'),
            __('reports.late'),
            __('reports.missed'),
            __('reports.open_followups'),
        ];

        $mothers = $this->scope->mothers($user, $filters)->with('facility')->get();
        $items = $this->scope->scheduleItems($user, $filters)->get();
        $followups = $this->scope->followups($user, $filters)->where('status', 'open')->get();

        $rows = [];
        $byClinic = $mothers->groupBy('facility_id');
        foreach ($byClinic as $facilityId => $clinicMothers) {
            $ids = $clinicMothers->pluck('id');
            $clinicItems = $items->whereIn('mother_id', $ids);
            $facility = $clinicMothers->first()?->facility;
            $rows[] = $this->privacy->suppressRow($user, [
                __('reports.group') => __('reports.clinic'),
                __('reports.name') => $facility?->name ?? '—',
                __('reports.registered') => $clinicMothers->count(),
                __('reports.due') => $clinicItems->where('status', ScheduleItemStatus::Due)->count(),
                __('reports.completed_on_time') => $clinicItems->where('status', ScheduleItemStatus::Completed)->where('completed_late', false)->count(),
                __('reports.late') => $clinicItems->where('status', ScheduleItemStatus::Completed)->where('completed_late', true)->count(),
                __('reports.missed') => $clinicItems->where('status', ScheduleItemStatus::Missed)->count(),
                __('reports.open_followups') => $followups->whereIn('mother_id', $ids)->count(),
            ], [
                __('reports.registered'), __('reports.due'), __('reports.completed_on_time'),
                __('reports.late'), __('reports.missed'), __('reports.open_followups'),
            ]);
        }

        $assignments = MotherMidwifeAssignment::query()
            ->whereNull('unassigned_at')
            ->whereIn('mother_id', $mothers->pluck('id') ?: [0])
            ->with('midwife')
            ->get()
            ->groupBy('midwife_id');

        foreach ($assignments as $midwifeId => $assigned) {
            $ids = $assigned->pluck('mother_id');
            $midwifeItems = $items->whereIn('mother_id', $ids);
            $midwife = $assigned->first()?->midwife;
            $rows[] = $this->privacy->suppressRow($user, [
                __('reports.group') => __('reports.midwife'),
                __('reports.name') => $midwife?->displayName() ?? '—',
                __('reports.registered') => $ids->unique()->count(),
                __('reports.due') => $midwifeItems->where('status', ScheduleItemStatus::Due)->count(),
                __('reports.completed_on_time') => $midwifeItems->where('status', ScheduleItemStatus::Completed)->where('completed_late', false)->count(),
                __('reports.late') => $midwifeItems->where('status', ScheduleItemStatus::Completed)->where('completed_late', true)->count(),
                __('reports.missed') => $midwifeItems->where('status', ScheduleItemStatus::Missed)->count(),
                __('reports.open_followups') => $followups->whereIn('mother_id', $ids)->count(),
            ], [
                __('reports.registered'), __('reports.due'), __('reports.completed_on_time'),
                __('reports.late'), __('reports.missed'), __('reports.open_followups'),
            ]);
        }

        return [
            'title' => __('reports.follow_up'),
            'headers' => $headers,
            'rows' => $rows,
            'chart' => collect($rows)->where(__('reports.group'), __('reports.clinic'))->map(fn ($row) => [
                'label' => (string) $row[__('reports.name')],
                'value' => $row[__('reports.registered')],
            ])->values()->all(),
        ];
    }

    /**
     * @return array{title: string, headers: list<string>, rows: list<array<string, mixed>>, chart: list<array{label: string, value: int|float|string}>}
     */
    private function ancCoverage(User $user, DashboardFilters $filters): array
    {
        $deliveries = $this->scope->deliveries($user, $filters)
            ->whereDate('delivery_date', '>=', $filters->from)
            ->whereDate('delivery_date', '<=', $filters->to)
            ->get();

        $buckets = ['0' => 0, '1-3' => 0, '4-7' => 0, '8+' => 0];
        foreach ($deliveries as $delivery) {
            $count = $this->scope->scheduleItems($user, $filters)
                ->where('pregnancy_id', $delivery->pregnancy_id)
                ->where('event_type', ScheduleEventType::AncContact)
                ->where('status', ScheduleItemStatus::Completed)
                ->count();
            if ($count === 0) {
                $count = $this->scope->visits($user, $filters)
                    ->where('pregnancy_id', $delivery->pregnancy_id)
                    ->where('visit_type', VisitType::Anc)
                    ->count();
            }
            $bucket = match (true) {
                $count === 0 => '0',
                $count <= 3 => '1-3',
                $count <= 7 => '4-7',
                default => '8+',
            };
            $buckets[$bucket]++;
        }

        $headers = [__('reports.anc_contacts'), __('reports.count')];
        $rows = [];
        foreach ($buckets as $label => $count) {
            $rows[] = $this->privacy->suppressRow($user, [
                __('reports.anc_contacts') => $label,
                __('reports.count') => $count,
            ], [__('reports.count')]);
        }

        return [
            'title' => __('reports.anc_coverage'),
            'headers' => $headers,
            'rows' => $rows,
            'chart' => collect($buckets)->map(fn ($count, $label) => [
                'label' => (string) $label,
                'value' => $this->privacy->suppress($user, $count),
            ])->values()->all(),
        ];
    }

    /**
     * @return array{title: string, headers: list<string>, rows: list<array<string, mixed>>, chart: list<array{label: string, value: int|float|string}>}
     */
    private function postnatalCoverage(User $user, DashboardFilters $filters): array
    {
        $deliveries = $this->scope->deliveries($user, $filters)
            ->whereDate('delivery_date', '>=', $filters->from)
            ->whereDate('delivery_date', '<=', $filters->to)
            ->get();

        $withContact = 0;
        foreach ($deliveries as $delivery) {
            $deliveryDate = $delivery->delivery_date->toDateString();
            $windowEnd = $delivery->delivery_date->copy()->addDay()->toDateString();
            $completed = $this->scope->scheduleItems($user, $filters)
                ->where('mother_id', $delivery->mother_id)
                ->where('event_type', ScheduleEventType::PncContact)
                ->where('status', ScheduleItemStatus::Completed)
                ->whereDate('window_start', $deliveryDate)
                ->whereDate('window_end', '<=', $windowEnd)
                ->exists();
            if (! $completed) {
                $completed = $this->scope->visits($user, $filters)
                    ->where('mother_id', $delivery->mother_id)
                    ->where('visit_type', VisitType::PncMother)
                    ->whereDate('visit_date', '>=', $deliveryDate)
                    ->whereDate('visit_date', '<=', $windowEnd)
                    ->exists();
            }
            if ($completed) {
                $withContact++;
            }
        }

        $total = $deliveries->count();
        $share = $total > 0 ? round(($withContact / $total) * 100, 1) : 0.0;
        $headers = [__('reports.metric'), __('reports.value')];
        $rows = [
            $this->privacy->suppressRow($user, [
                __('reports.metric') => __('reports.deliveries'),
                __('reports.value') => $total,
            ], [__('reports.value')]),
            $this->privacy->suppressRow($user, [
                __('reports.metric') => __('reports.pnc_within_first_window'),
                __('reports.value') => $withContact,
            ], [__('reports.value')]),
            [
                __('reports.metric') => __('reports.coverage_share'),
                __('reports.value') => $share.'%',
            ],
        ];

        return [
            'title' => __('reports.postnatal_coverage'),
            'headers' => $headers,
            'rows' => $rows,
            'chart' => [
                ['label' => __('reports.pnc_within_first_window'), 'value' => $this->privacy->suppress($user, $withContact)],
                ['label' => __('reports.without_first_pnc'), 'value' => $this->privacy->suppress($user, max(0, $total - $withContact))],
            ],
        ];
    }

    /**
     * @return array{title: string, headers: list<string>, rows: list<array<string, mixed>>, chart: list<array{label: string, value: int|float|string}>}
     */
    private function deliveries(User $user, DashboardFilters $filters): array
    {
        $rowsData = $this->scope->deliveries($user, $filters)
            ->whereDate('delivery_date', '>=', $filters->from)
            ->whereDate('delivery_date', '<=', $filters->to)
            ->with('babies')
            ->get();

        $headers = [__('reports.group'), __('reports.name'), __('reports.count')];
        $rows = [];

        $place = [
            'facility' => $rowsData->filter(fn ($row) => $row->place_type === DeliveryPlaceType::Facility)->count(),
            'home' => $rowsData->filter(fn ($row) => $row->place_type === DeliveryPlaceType::Home)->count(),
            'other' => $rowsData->filter(fn ($row) => in_array($row->place_type, [DeliveryPlaceType::OnTheWay, DeliveryPlaceType::Other], true))->count(),
        ];
        foreach ($place as $name => $count) {
            $rows[] = $this->countRow($user, __('reports.place'), $name, $count);
        }

        $attendant = [
            'skilled' => $rowsData->filter(fn ($row) => in_array($row->attendant_type, [AttendantType::ProjectMidwife, AttendantType::OtherSkilled], true))->count(),
            'not_skilled' => $rowsData->filter(fn ($row) => in_array($row->attendant_type, [AttendantType::TraditionalBirthAttendant, AttendantType::FamilyMember, AttendantType::None], true))->count(),
            'unknown' => $rowsData->filter(fn ($row) => $row->attendant_type === AttendantType::Unknown)->count(),
        ];
        foreach ($attendant as $name => $count) {
            $rows[] = $this->countRow($user, __('reports.attendant'), $name, $count);
        }

        foreach ($rowsData->groupBy(fn ($row) => $row->delivery_mode?->value ?? 'unknown') as $mode => $group) {
            $rows[] = $this->countRow($user, __('reports.mode'), (string) $mode, $group->count());
        }
        foreach ($rowsData->groupBy(fn ($row) => $row->mother_outcome?->value ?? 'unknown') as $outcome => $group) {
            $rows[] = $this->countRow($user, __('reports.outcome'), (string) $outcome, $group->count());
        }

        $complications = Complication::query()
            ->whereIn('subject_id', $rowsData->pluck('mother_id') ?: [0])
            ->where('subject_type', 'mother')
            ->whereDate('detected_date', '>=', $filters->from)
            ->whereDate('detected_date', '<=', $filters->to)
            ->with('type')
            ->get()
            ->groupBy(fn ($row) => $row->type?->name ?? '—');
        foreach ($complications as $name => $group) {
            $rows[] = $this->countRow($user, __('reports.complications'), (string) $name, $group->count());
        }

        return [
            'title' => __('reports.deliveries_report'),
            'headers' => $headers,
            'rows' => $rows,
            'chart' => collect($place)->map(fn ($count, $label) => [
                'label' => (string) $label,
                'value' => $this->privacy->suppress($user, $count),
            ])->values()->all(),
        ];
    }

    /**
     * @return array{title: string, headers: list<string>, rows: list<array<string, mixed>>, chart: list<array{label: string, value: int|float|string}>}
     */
    private function vaccination(User $user, DashboardFilters $filters): array
    {
        $items = $this->scope->scheduleItems($user, $filters)
            ->where('event_type', ScheduleEventType::VaccineDose)
            ->whereDate('due_date', '>=', $filters->from)
            ->whereDate('due_date', '<=', $filters->to)
            ->with('vaccine')
            ->get()
            ->groupBy(fn ($item) => ($item->vaccine?->name ?? $item->label).' #'.($item->dose_number ?? ''));

        $headers = [__('reports.vaccine_dose'), __('reports.due'), __('reports.given_on_time'), __('reports.given_late'), __('reports.overdue')];
        $rows = [];
        foreach ($items as $label => $group) {
            $rows[] = $this->privacy->suppressRow($user, [
                __('reports.vaccine_dose') => $label,
                __('reports.due') => $group->count(),
                __('reports.given_on_time') => $group->where('status', ScheduleItemStatus::Completed)->where('completed_late', false)->count(),
                __('reports.given_late') => $group->where('status', ScheduleItemStatus::Completed)->where('completed_late', true)->count(),
                __('reports.overdue') => $group->where('status', ScheduleItemStatus::Missed)->count(),
            ], [__('reports.due'), __('reports.given_on_time'), __('reports.given_late'), __('reports.overdue')]);
        }

        return [
            'title' => __('reports.vaccination'),
            'headers' => $headers,
            'rows' => $rows,
            'chart' => collect($rows)->map(fn ($row) => [
                'label' => (string) $row[__('reports.vaccine_dose')],
                'value' => $row[__('reports.due')],
            ])->values()->all(),
        ];
    }

    /**
     * @return array{title: string, headers: list<string>, rows: list<array<string, mixed>>, chart: list<array{label: string, value: int|float|string}>}
     */
    private function riskComplications(User $user, DashboardFilters $filters): array
    {
        $motherIds = $this->scope->mothers($user, $filters)->pluck('id');
        $headers = [__('reports.group'), __('reports.name'), __('reports.count')];
        $rows = [];

        $factors = MotherRiskFactor::query()
            ->whereHas('pregnancy', fn ($pregnancy) => $pregnancy->whereIn('mother_id', $motherIds ?: [0]))
            ->with('factor')
            ->get()
            ->groupBy('risk_factor_id');

        foreach ($factors as $group) {
            $factor = $group->first()?->factor;
            if ($factor && $this->isRestrictedRiskFactor($factor) && $this->privacy->hideRestricted($user)) {
                continue;
            }
            $rows[] = $this->countRow($user, __('reports.risk_factor'), $factor?->name ?? '—', $group->count());
        }

        $complications = Complication::query()
            ->where('subject_type', 'mother')
            ->whereIn('subject_id', $motherIds ?: [0])
            ->whereDate('detected_date', '>=', $filters->from)
            ->whereDate('detected_date', '<=', $filters->to)
            ->with('type')
            ->get();

        foreach ($complications->groupBy(fn ($row) => ($row->type?->name ?? '—').' / '.($row->severity?->value ?? '')) as $label => $group) {
            $rows[] = $this->countRow($user, __('reports.complications'), (string) $label, $group->count());
        }

        if (! $this->privacy->hideRestricted($user)) {
            $cards = $this->kpis->compute($user, $filters);
            $rows[] = $this->countRow($user, __('reports.restricted'), __('reports.restricted_conditions'), (int) $cards['restricted_conditions']);
            $rows[] = $this->countRow($user, __('reports.restricted'), __('reports.restricted_labs'), (int) $cards['restricted_labs']);
            $rows[] = $this->countRow($user, __('reports.restricted'), __('reports.restricted_medications'), (int) $cards['restricted_medications']);
        }

        return [
            'title' => __('reports.risk_complications'),
            'headers' => $headers,
            'rows' => $rows,
            'chart' => collect($rows)->where(__('reports.group'), __('reports.risk_factor'))->map(fn ($row) => [
                'label' => (string) $row[__('reports.name')],
                'value' => $row[__('reports.count')],
            ])->values()->all(),
        ];
    }

    /**
     * @return array{title: string, headers: list<string>, rows: list<array<string, mixed>>, chart: list<array{label: string, value: int|float|string}>}
     */
    private function referrals(User $user, DashboardFilters $filters): array
    {
        $referrals = $this->scope->referrals($user, $filters)
            ->whereDate('referred_at', '>=', $filters->from)
            ->whereDate('referred_at', '<=', $filters->to)
            ->with('reason')
            ->get();

        $headers = [__('reports.group'), __('reports.name'), __('reports.count')];
        $rows = [];
        foreach ($referrals->groupBy(fn ($row) => $row->reason?->name ?? '—') as $name => $group) {
            $rows[] = $this->countRow($user, __('reports.reason'), (string) $name, $group->count());
        }
        foreach ($referrals->groupBy(fn ($row) => $row->urgency?->value ?? '—') as $name => $group) {
            $rows[] = $this->countRow($user, __('reports.urgency'), (string) $name, $group->count());
        }
        foreach ($referrals->groupBy(fn ($row) => $row->status?->value ?? '—') as $name => $group) {
            $rows[] = $this->countRow($user, __('reports.status'), (string) $name, $group->count());
        }

        $confirmed = $referrals->filter(fn ($row) => $row->status?->value !== 'referred' && $row->status_updated_at && $row->referred_at);
        $avgDays = $confirmed->count() > 0
            ? round($confirmed->avg(fn ($row) => $row->referred_at->diffInDays($row->status_updated_at)), 1)
            : 0;
        $rows[] = [
            __('reports.group') => __('reports.average_days_to_confirmation'),
            __('reports.name') => __('reports.average_days_to_confirmation'),
            __('reports.count') => $avgDays,
        ];

        return [
            'title' => __('reports.referrals'),
            'headers' => $headers,
            'rows' => $rows,
            'chart' => collect($rows)->where(__('reports.group'), __('reports.status'))->map(fn ($row) => [
                'label' => (string) $row[__('reports.name')],
                'value' => $row[__('reports.count')],
            ])->values()->all(),
        ];
    }

    /**
     * @return array{title: string, headers: list<string>, rows: list<array<string, mixed>>, chart: list<array{label: string, value: int|float|string}>}
     */
    private function missedVisitReasons(User $user, DashboardFilters $filters): array
    {
        $followupIds = $this->scope->followups($user, $filters)->pluck('id');
        $attempts = FollowupAttempt::query()
            ->whereIn('missed_visit_followup_id', $followupIds ?: [0])
            ->whereDate('attempted_at', '>=', $filters->from)
            ->whereDate('attempted_at', '<=', $filters->to)
            ->with('reason')
            ->get()
            ->groupBy(fn ($row) => $row->reason?->name ?? __('reports.no_reason'));

        $headers = [__('reports.reason'), __('reports.count')];
        $rows = [];
        foreach ($attempts as $name => $group) {
            $rows[] = $this->privacy->suppressRow($user, [
                __('reports.reason') => $name,
                __('reports.count') => $group->count(),
            ], [__('reports.count')]);
        }

        return [
            'title' => __('reports.missed_visit_reasons'),
            'headers' => $headers,
            'rows' => $rows,
            'chart' => collect($rows)->map(fn ($row) => [
                'label' => (string) $row[__('reports.reason')],
                'value' => $row[__('reports.count')],
            ])->values()->all(),
        ];
    }

    /**
     * @return array{title: string, headers: list<string>, rows: list<array<string, mixed>>, chart: list<array{label: string, value: int|float|string}>}
     */
    private function sms(User $user, DashboardFilters $filters): array
    {
        $messages = $this->scope->sms($user, $filters)
            ->whereDate('created_at', '>=', $filters->from)
            ->whereDate('created_at', '<=', $filters->to)
            ->get();

        $headers = [__('reports.group'), __('reports.name'), __('reports.count'), __('reports.cost')];
        $rows = [];
        foreach ($messages->groupBy(fn ($row) => $row->message_type?->value ?? '—') as $name => $group) {
            $rows[] = $this->smsRow($user, __('reports.type'), (string) $name, $group);
        }
        foreach ($messages->groupBy(fn ($row) => $row->status?->value ?? '—') as $name => $group) {
            $rows[] = $this->smsRow($user, __('reports.status'), (string) $name, $group);
        }
        foreach ($messages->groupBy(fn ($row) => $row->language_code ?? '—') as $name => $group) {
            $rows[] = $this->smsRow($user, __('reports.language'), (string) $name, $group);
        }

        return [
            'title' => __('reports.sms'),
            'headers' => $headers,
            'rows' => $rows,
            'chart' => collect($rows)->where(__('reports.group'), __('reports.status'))->map(fn ($row) => [
                'label' => (string) $row[__('reports.name')],
                'value' => $row[__('reports.count')],
            ])->values()->all(),
        ];
    }

    /**
     * @return array{title: string, headers: list<string>, rows: list<array<string, mixed>>, chart: list<array{label: string, value: int|float|string}>}
     */
    private function dataQuality(User $user, DashboardFilters $filters): array
    {
        $mothers = $this->scope->mothers($user, $filters);
        $headers = [__('reports.metric'), __('reports.count')];
        $metrics = [
            __('reports.no_phone') => (clone $mothers)->whereNull('phone_hash')->count(),
            __('reports.wrong_number') => (clone $mothers)->where('phone_may_be_wrong', true)->count(),
            __('reports.missing_history') => (clone $mothers)->whereNull('history_recorded_at')->count(),
            __('reports.late_visits') => $this->scope->visits($user, $filters)->where('recorded_late', true)->count(),
            __('reports.late_deliveries') => $this->scope->deliveries($user, $filters)->where('recorded_late', true)->count(),
            __('reports.possible_duplicate_visits') => $this->scope->visits($user, $filters)->where('is_possible_duplicate', true)->count(),
        ];

        $rows = [];
        foreach ($metrics as $label => $count) {
            $rows[] = $this->privacy->suppressRow($user, [
                __('reports.metric') => $label,
                __('reports.count') => $count,
            ], [__('reports.count')]);
        }

        return [
            'title' => __('reports.data_quality'),
            'headers' => $headers,
            'rows' => $rows,
            'chart' => collect($rows)->map(fn ($row) => [
                'label' => (string) $row[__('reports.metric')],
                'value' => $row[__('reports.count')],
            ])->values()->all(),
        ];
    }

    /**
     * @return array{title: string, headers: list<string>, rows: list<array<string, mixed>>, chart: list<array{label: string, value: int|float|string}>}
     */
    private function partnerMonthly(User $user, DashboardFilters $filters): array
    {
        $cards = $this->kpis->cards($user, $filters);
        $headers = [__('reports.metric'), __('reports.value')];
        $rows = [];
        foreach ($cards as $metric => $value) {
            $rows[] = [
                __('reports.metric') => __('reports.kpi.'.$metric),
                __('reports.value') => $value,
            ];
        }

        foreach ([ReportKey::AncCoverage, ReportKey::PostnatalCoverage] as $coverage) {
            $report = $this->run($user, $coverage, $filters);
            foreach ($report['rows'] as $row) {
                $label = implode(' · ', array_map('strval', $row));
                $rows[] = [
                    __('reports.metric') => $report['title'],
                    __('reports.value') => $label,
                ];
            }
        }

        return [
            'title' => __('reports.partner_monthly'),
            'headers' => $headers,
            'rows' => $rows,
            'chart' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function countRow(User $user, string $group, string $name, int $count): array
    {
        return $this->privacy->suppressRow($user, [
            __('reports.group') => $group,
            __('reports.name') => $name,
            __('reports.count') => $count,
        ], [__('reports.count')]);
    }

    /**
     * @param  Collection<int, mixed>  $group
     * @return array<string, mixed>
     */
    private function smsRow(User $user, string $group, string $name, Collection $groupRows): array
    {
        return $this->privacy->suppressRow($user, [
            __('reports.group') => $group,
            __('reports.name') => $name,
            __('reports.count') => $groupRows->count(),
            __('reports.cost') => number_format((float) $groupRows->sum('cost'), 4, '.', ''),
        ], [__('reports.count')]);
    }

    private function isRestrictedRiskFactor(RiskFactor $factor): bool
    {
        return $factor->code === 'hiv_positive';
    }
}
