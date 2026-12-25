@extends('layouts.app')
@section('title', __('visits.visits'))
@section('content')
    <x-card :title="__('visits.visits')">
        <div class="mb-3 d-flex gap-2">
            @can('visits.record')
                <a class="btn btn-primary" href="{{ route('visits.create') }}">{{ __('visits.record') }}</a>
            @endcan
            <a class="btn btn-outline-secondary" href="{{ route('visits.index', ['duplicates' => 1]) }}">{{ __('visits.unreviewed_duplicates') }}</a>
        </div>
        <x-table :headers="[__('visits.date'), __('visits.mother'), __('visits.type'), __('visits.schedule_item'), __('visits.performer'), __('visits.danger_signs'), __('visits.alerts'), '']" :paginator="$visits" :empty="$visits->isEmpty()">
            @foreach ($visits as $visit)
                <tr>
                    <td>{{ $visit->visit_date?->toDateString() }}</td>
                    <td>{{ $visit->baby?->displayName() ?? $visit->mother?->displayName() }}</td>
                    <td>{{ $visit->visit_type->value }}</td>
                    <td>{{ $visit->scheduleItem?->label ?? '—' }}</td>
                    <td>{{ $visit->performedBy?->displayName() ?? $visit->performed_by_name }}</td>
                    <td>@if ($visit->has_danger_signs)<span class="badge text-bg-danger">{{ __('visits.danger_signs') }}</span>@endif</td>
                    <td>@if ($visit->has_alerts)<span class="badge text-bg-warning">{{ __('visits.alerts') }}</span>@endif
                        @if ($visit->is_possible_duplicate && ! $visit->duplicate_reviewed_at)<span class="badge text-bg-secondary">{{ __('visits.possible_duplicate') }}</span>@endif
                    </td>
                    <td><a href="{{ route('visits.show', $visit) }}">{{ __('visits.visits') }}</a></td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
