@can('visits.record')
    <a class="btn btn-primary mb-3" href="{{ route('visits.create', $createParams) }}">{{ __('visits.record') }}</a>
@endcan
<x-table :headers="[__('visits.date'), __('visits.type'), __('visits.schedule_item'), __('visits.performer'), __('visits.danger_signs'), __('visits.alerts')]" :empty="$visits->isEmpty()">
    @foreach ($visits as $visit)
        <tr>
            <td><a href="{{ route('visits.show', $visit) }}">{{ $visit->visit_date?->toDateString() }}</a></td>
            <td>{{ $visit->visit_type->value }}</td>
            <td>{{ $visit->scheduleItem?->label ?? '—' }}</td>
            <td>{{ $visit->performedBy?->displayName() ?? $visit->performed_by_name }}</td>
            <td>@if ($visit->has_danger_signs)<span class="badge text-bg-danger">{{ __('visits.danger_signs') }}</span>@endif</td>
            <td>@if ($visit->has_alerts)<span class="badge text-bg-warning">{{ __('visits.alerts') }}</span>@endif</td>
        </tr>
    @endforeach
</x-table>
