@extends('layouts.app')

@section('title', __('layout.dashboard'))

@section('subtitle')
    @if ($partner)
        {{ __('reports.scope_partner') }}
    @elseif (auth()->user()->hasRoleName(\App\Enums\RoleName::Midwife))
        {{ __('reports.scope_my_mothers') }}
    @elseif (auth()->user()->hasRoleName(\App\Enums\RoleName::Supervisor) || auth()->user()->hasRoleName(\App\Enums\RoleName::DataClerk))
        {{ __('reports.scope_clinics') }}
    @else
        {{ __('reports.scope_all') }}
    @endif
@endsection

@section('content')
    @php
        $kpiMeta = [
            'mothers_under_follow_up' => ['icon' => 'bi-heart-pulse'],
            'new_registrations' => ['icon' => 'bi-person-plus'],
            'first_trimester_share' => ['icon' => 'bi-calendar-heart'],
            'visits_due_this_week' => ['icon' => 'bi-calendar-check'],
            'visits_missed_open' => ['icon' => 'bi-exclamation-circle', 'tone' => 'warn'],
            'on_time_visit_rate' => ['icon' => 'bi-check2-circle'],
            'high_risk_mothers' => ['icon' => 'bi-exclamation-triangle', 'tone' => 'alert'],
            'deliveries' => ['icon' => 'bi-hospital'],
            'babies_under_follow_up' => ['icon' => 'bi-emoji-smile'],
            'vaccine_doses_overdue' => ['icon' => 'bi-shield-plus', 'tone' => 'warn'],
            'open_referrals' => ['icon' => 'bi-arrow-left-right'],
            'overdue_referrals' => ['icon' => 'bi-clock-history', 'tone' => 'alert'],
            'open_followups' => ['icon' => 'bi-telephone', 'tone' => 'warn'],
            'sms_sent' => ['icon' => 'bi-chat-dots'],
            'sms_delivered' => ['icon' => 'bi-chat-left-text'],
            'sms_failed' => ['icon' => 'bi-chat-left-dots', 'tone' => 'alert'],
            'sms_cost' => ['icon' => 'bi-cash'],
            'staff_documents_expiring' => ['icon' => 'bi-file-earmark-text', 'tone' => 'warn'],
            'restricted_conditions' => ['icon' => 'bi-lock'],
            'restricted_labs' => ['icon' => 'bi-lock'],
            'restricted_medications' => ['icon' => 'bi-lock'],
        ];
        $kpiKeys = [
            'mothers_under_follow_up', 'new_registrations', 'first_trimester_share',
            'visits_due_this_week', 'visits_missed_open', 'on_time_visit_rate',
            'high_risk_mothers', 'deliveries', 'babies_under_follow_up', 'vaccine_doses_overdue',
            'open_referrals', 'overdue_referrals', 'open_followups',
            'sms_sent', 'sms_delivered', 'sms_failed', 'sms_cost',
        ];
        if (($cards['staff_documents_expiring'] ?? null) !== null) {
            $kpiKeys[] = 'staff_documents_expiring';
        }
        foreach (['restricted_conditions', 'restricted_labs', 'restricted_medications'] as $restrictedKey) {
            if (array_key_exists($restrictedKey, $cards)) {
                $kpiKeys[] = $restrictedKey;
            }
        }
    @endphp

    <x-card class="mb-3">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label" for="dashboard-from">{{ __('reports.from') }}</label>
                <input class="form-control" id="dashboard-from" type="date" name="from" value="{{ $filters->from }}">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="dashboard-to">{{ __('reports.to') }}</label>
                <input class="form-control" id="dashboard-to" type="date" name="to" value="{{ $filters->to }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="dashboard-clinic">{{ __('reports.clinic') }}</label>
                <select class="form-select" id="dashboard-clinic" name="facility_id">
                    <option value="">{{ __('reports.clinic') }}</option>
                    @foreach ($facilities as $facility)
                        <option value="{{ $facility->id }}" @selected($filters->facilityId == $facility->id)>{{ $facility->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="dashboard-area">{{ __('reports.area') }}</label>
                <select class="form-select" id="dashboard-area" name="area_id">
                    <option value="">{{ __('reports.area') }}</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected($filters->areaId == $area->id)>{{ $area->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100">{{ __('reports.filter') }}</button>
            </div>
        </form>

        @if ($partner && $canExport)
            <form method="POST" action="{{ route('reports.partner') }}" class="row g-3 align-items-end mt-1">
                @csrf
                <div class="col-md-3">
                    <label class="form-label" for="partner-month">{{ __('reports.month') }}</label>
                    <input class="form-control" id="partner-month" type="month" name="month" value="{{ now()->format('Y-m') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="partner-format">{{ __('reports.export') }}</label>
                    <select class="form-select" id="partner-format" name="format">
                        <option value="pdf">{{ __('reports.pdf') }}</option>
                        <option value="csv">{{ __('reports.csv') }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-primary w-100">{{ __('reports.partner_download') }}</button>
                </div>
            </form>
        @endif
    </x-card>

    <div class="row g-3 mb-3">
        @foreach ($kpiKeys as $key)
            @php
                $value = $cards[$key] ?? '—';
                $tone = $kpiMeta[$key]['tone'] ?? null;
                $isAlert = in_array($tone, ['alert', 'warn'], true) && is_numeric($value) && (float) $value > 0;
            @endphp
            <div class="col-6 col-xl-3">
                <div class="uc-kpi{{ $isAlert ? ' is-'.$tone : '' }}">
                    <span class="uc-kpi-icon" aria-hidden="true"><i class="bi {{ $kpiMeta[$key]['icon'] }}"></i></span>
                    <div>
                        <div class="uc-kpi-label">{{ __('reports.kpi.'.$key) }}</div>
                        <div class="uc-kpi-value">
                            {{ $value }}@if (str_ends_with($key, '_rate') || $key === 'first_trimester_share')%@endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <x-card :title="__('reports.place')">
                <div class="uc-split">
                    <div class="uc-split-item">
                        <span>{{ __('reports.kpi.deliveries_facility') }}</span>
                        <strong>{{ $cards['deliveries_facility'] }}</strong>
                    </div>
                    <div class="uc-split-item">
                        <span>{{ __('reports.kpi.deliveries_home') }}</span>
                        <strong>{{ $cards['deliveries_home'] }}</strong>
                    </div>
                    <div class="uc-split-item">
                        <span>{{ __('reports.kpi.deliveries_other') }}</span>
                        <strong>{{ $cards['deliveries_other'] }}</strong>
                    </div>
                </div>
            </x-card>
        </div>
        <div class="col-lg-6">
            <x-card :title="__('reports.attendant')">
                <div class="uc-split">
                    <div class="uc-split-item">
                        <span>{{ __('reports.kpi.deliveries_skilled') }}</span>
                        <strong>{{ $cards['deliveries_skilled'] }}</strong>
                    </div>
                    <div class="uc-split-item">
                        <span>{{ __('reports.kpi.deliveries_not_skilled') }}</span>
                        <strong>{{ $cards['deliveries_not_skilled'] }}</strong>
                    </div>
                    <div class="uc-split-item">
                        <span>{{ __('reports.kpi.deliveries_unknown_attendant') }}</span>
                        <strong>{{ $cards['deliveries_unknown_attendant'] }}</strong>
                    </div>
                </div>
            </x-card>
        </div>
    </div>

    @if ($lists)
        <x-card :title="__('reports.home_due_missed')" class="mb-3">
            <x-table :headers="[__('mothers.name'), __('schedule.label'), __('schedule.status'), __('schedule.due_date')]" :paginator="$lists['due_missed']" :empty="$lists['due_missed']->isEmpty()">
                @foreach ($lists['due_missed'] as $item)
                    <tr>
                        <td>
                            @if ($item->baby)
                                <a href="{{ route('babies.show', $item->baby) }}">{{ $item->baby->displayName() }}</a>
                            @else
                                <a href="{{ route('mothers.show', $item->mother) }}">{{ $item->mother?->displayName() }}</a>
                            @endif
                            @if ($item->mother?->is_high_risk)
                                <span class="badge text-bg-danger">{{ __('mothers.high') }}</span>
                            @endif
                        </td>
                        <td>{{ $item->label }}</td>
                        <td>{{ $item->status->value }}</td>
                        <td>{{ $item->due_date?->toDateString() }}</td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>

        <x-card :title="__('reports.home_danger_signs')" class="mb-3">
            <x-table :headers="[__('mothers.name'), __('reports.name'), __('visits.date')]" :paginator="$lists['danger_signs']" :empty="$lists['danger_signs']->isEmpty()">
                @foreach ($lists['danger_signs'] as $row)
                    <tr>
                        <td>
                            @if ($row->visit?->mother)
                                <a href="{{ route('mothers.show', $row->visit->mother) }}">{{ $row->visit->mother->displayName() }}</a>
                            @endif
                        </td>
                        <td>{{ $row->dangerSign?->name }}</td>
                        <td>{{ $row->visit?->visit_date?->toDateString() }}</td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>

        <x-card :title="__('reports.home_overdue_referrals')">
            <x-table :headers="[__('mothers.name'), __('reports.reason'), __('reports.status')]" :paginator="$lists['overdue_referrals']" :empty="$lists['overdue_referrals']->isEmpty()">
                @foreach ($lists['overdue_referrals'] as $referral)
                    <tr>
                        <td>
                            @if ($referral->mother)
                                <a href="{{ route('referrals.show', $referral) }}">{{ $referral->mother->displayName() }}</a>
                            @endif
                        </td>
                        <td>{{ $referral->reason?->name }}</td>
                        <td>{{ $referral->status->value }}</td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    @endif
@endsection
