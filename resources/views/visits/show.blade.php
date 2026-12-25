@extends('layouts.app')
@section('title', __('visits.visits'))
@section('content')
    <x-card :title="__('visits.visits').' · '.$visit->visit_date?->toDateString()">
        @if ($visit->has_alerts)<div class="alert alert-warning">{{ __('visits.alerts') }}</div>@endif
        @if ($visit->has_danger_signs)<div class="alert alert-danger">{{ __('visits.danger_signs') }}</div>@endif
        @if ($visit->recorded_late)<div class="alert alert-info">{{ __('visits.recorded_late') }}</div>@endif
        @if ($visit->is_possible_duplicate && ! $visit->duplicate_reviewed_at)
            <div class="alert alert-secondary">{{ __('visits.possible_duplicate') }}
                @can('reviewDuplicate', $visit)
                    <form class="d-inline" method="POST" action="{{ route('visits.duplicate', $visit) }}">@csrf<button class="btn btn-sm btn-outline-primary">{{ __('visits.mark_reviewed') }}</button></form>
                @endcan
            </div>
        @endif
        <p>{{ __('visits.mother') }}: <a href="{{ route('mothers.show', $visit->mother) }}">{{ $visit->mother->displayName() }}</a></p>
        @if ($visit->baby)<p>{{ __('visits.baby') }}: <a href="{{ route('babies.show', $visit->baby) }}">{{ $visit->baby->displayName() }}</a></p>@endif
        <p>{{ __('visits.type') }}: {{ $visit->visit_type->value }}</p>
        <p>{{ __('visits.schedule_item') }}: {{ $visit->scheduleItem?->label ?? '—' }}</p>
        <p>{{ __('visits.performer') }}: {{ $visit->performedBy?->displayName() ?? $visit->performed_by_name }}</p>
        @if ($visit->ancDetail)
            <p class="{{ $visit->has_alerts ? 'fw-bold text-danger' : '' }}">BP {{ $visit->ancDetail->bp_systolic }}/{{ $visit->ancDetail->bp_diastolic }}</p>
        @endif
        @if ($visit->pncDetail)
            <p class="{{ $visit->has_alerts ? 'fw-bold text-danger' : '' }}">BP {{ $visit->pncDetail->bp_systolic }}/{{ $visit->pncDetail->bp_diastolic }}</p>
            @if ($canSensitive)
                <p>{{ $visit->pncDetail->mood_notes }}</p>
                <p>{{ $visit->pncDetail->family_planning_method }}</p>
            @else
                <p>{{ __('visits.restricted') }}</p>
            @endif
        @endif
        @if ($visit->babyCheckupDetail)
            <p class="{{ $visit->has_alerts ? 'fw-bold text-danger' : '' }}">Temp {{ $visit->babyCheckupDetail->temperature_c }} · RR {{ $visit->babyCheckupDetail->respiratory_rate }}</p>
        @endif
        <h5>{{ __('visits.danger_signs') }}</h5>
        <ul>
            @foreach ($visit->dangerSigns as $row)
                <li>{{ $row->dangerSign?->translatedName() }}: {{ $row->present ? 'yes' : 'no' }}</li>
            @endforeach
        </ul>
        <h5>{{ __('visits.labs') }}</h5>
        <ul>
            @foreach ($visit->labResults as $lab)
                @if ($lab->is_restricted && ! $canSensitive)
                    <li>{{ __('visits.restricted') }}</li>
                @else
                    <li>{{ $lab->type?->translatedName() }}: {{ $lab->result_numeric ?? $lab->result_value }}
                        @if ($lab->result_value === 'positive') <span class="badge text-bg-warning">{{ __('visits.consider_referral') }}</span>@endif
                    </li>
                @endif
            @endforeach
        </ul>
        @if ($visit->amended_at)
            <p>{{ __('visits.amendment_history') }}: {{ $visit->amendment_reason }} · {{ $visit->amended_at }}</p>
        @endif
        @can('update', $visit)
            <a class="btn btn-outline-primary" href="{{ route('visits.edit', $visit) }}">{{ __('visits.edit') }}</a>
        @endcan
        @can('delete', $visit)
            <form method="POST" action="{{ route('visits.destroy', $visit) }}" class="mt-2">
                @csrf
                @method('DELETE')
                <input class="form-control mb-2" name="reason" placeholder="{{ __('visits.reason') }}" required>
                <button class="btn btn-outline-danger">{{ __('visits.delete') }}</button>
            </form>
        @endcan
    </x-card>
@endsection
