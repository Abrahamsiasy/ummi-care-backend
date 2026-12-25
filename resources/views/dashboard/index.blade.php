@extends('layouts.app')

@section('title', __('layout.dashboard'))

@section('content')
    <x-card :title="__('layout.dashboard')" class="mb-3">
        <p class="text-body-secondary mb-3">
            @if ($partner)
                {{ __('reports.scope_partner') }}
            @elseif (auth()->user()->hasRoleName(\App\Enums\RoleName::Midwife))
                {{ __('reports.scope_my_mothers') }}
            @elseif (auth()->user()->hasRoleName(\App\Enums\RoleName::Supervisor) || auth()->user()->hasRoleName(\App\Enums\RoleName::DataClerk))
                {{ __('reports.scope_clinics') }}
            @else
                {{ __('reports.scope_all') }}
            @endif
        </p>
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-2"><input class="form-control" type="date" name="from" value="{{ $filters->from }}"></div>
            <div class="col-md-2"><input class="form-control" type="date" name="to" value="{{ $filters->to }}"></div>
            <div class="col-md-3">
                <select class="form-select" name="facility_id">
                    <option value="">{{ __('reports.clinic') }}</option>
                    @foreach ($facilities as $facility)
                        <option value="{{ $facility->id }}" @selected($filters->facilityId == $facility->id)>{{ $facility->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="area_id">
                    <option value="">{{ __('reports.area') }}</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected($filters->areaId == $area->id)>{{ $area->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-primary">{{ __('reports.filter') }}</button></div>
        </form>

        @if ($partner && $canExport)
            <form method="POST" action="{{ route('reports.partner') }}" class="row g-2 mb-3">
                @csrf
                <div class="col-md-3"><input class="form-control" type="month" name="month" value="{{ now()->format('Y-m') }}"></div>
                <div class="col-md-3">
                    <select class="form-select" name="format">
                        <option value="pdf">{{ __('reports.pdf') }}</option>
                        <option value="csv">{{ __('reports.csv') }}</option>
                    </select>
                </div>
                <div class="col-md-3"><button class="btn btn-outline-primary">{{ __('reports.partner_download') }}</button></div>
            </form>
        @endif

        <div class="row g-3">
            @foreach ([
                'mothers_under_follow_up', 'new_registrations', 'first_trimester_share',
                'visits_due_this_week', 'visits_missed_open', 'on_time_visit_rate',
                'high_risk_mothers', 'deliveries', 'babies_under_follow_up', 'vaccine_doses_overdue',
                'open_referrals', 'overdue_referrals', 'open_followups',
                'sms_sent', 'sms_delivered', 'sms_failed', 'sms_cost',
            ] as $key)
                <div class="col-6 col-lg-3">
                    <div class="border rounded p-3 h-100">
                        <div class="text-body-secondary small">{{ __('reports.kpi.'.$key) }}</div>
                        <div class="fs-4">
                            {{ $cards[$key] ?? '—' }}@if (str_ends_with($key, '_rate') || $key === 'first_trimester_share')%@endif
                        </div>
                    </div>
                </div>
            @endforeach
            @if (($cards['staff_documents_expiring'] ?? null) !== null)
                <div class="col-6 col-lg-3">
                    <div class="border rounded p-3 h-100">
                        <div class="text-body-secondary small">{{ __('reports.kpi.staff_documents_expiring') }}</div>
                        <div class="fs-4">{{ $cards['staff_documents_expiring'] }}</div>
                    </div>
                </div>
            @endif
            @foreach (['restricted_conditions', 'restricted_labs', 'restricted_medications'] as $key)
                @if (array_key_exists($key, $cards))
                    <div class="col-6 col-lg-3">
                        <div class="border rounded p-3 h-100">
                            <div class="text-body-secondary small">{{ __('reports.kpi.'.$key) }}</div>
                            <div class="fs-4">{{ $cards[$key] }}</div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <div class="small text-body-secondary">{{ __('reports.kpi.deliveries') }} · {{ __('reports.place') }}</div>
                <div>{{ __('reports.place') }}: {{ $cards['deliveries_facility'] }} / {{ $cards['deliveries_home'] }} / {{ $cards['deliveries_other'] }}</div>
            </div>
            <div class="col-md-4">
                <div class="small text-body-secondary">{{ __('reports.attendant') }}</div>
                <div>{{ $cards['deliveries_skilled'] }} / {{ $cards['deliveries_not_skilled'] }} / {{ $cards['deliveries_unknown_attendant'] }}</div>
            </div>
        </div>
    </x-card>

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
