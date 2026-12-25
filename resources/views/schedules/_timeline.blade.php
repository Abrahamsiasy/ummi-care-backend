@php
    $today = \App\Support\Today::date();
@endphp
@if ($pendingBanner ?? false)
    <div class="alert alert-warning">{{ __('schedule.no_approved_template') }}</div>
@endif
<x-table :headers="[__('schedule.label'), __('schedule.due_date'), __('schedule.window'), __('schedule.status'), __('schedule.completed_by'), __('schedule.late'), '']" :empty="$items->isEmpty()">
    @foreach ($items as $item)
        <tr>
            <td>{{ $item->label }}</td>
            <td>{{ $item->due_date?->toDateString() }}</td>
            <td>{{ $item->window_start?->toDateString() }} – {{ $item->window_end?->toDateString() }}</td>
            <td><span class="badge text-bg-secondary">{{ $item->status->value }}</span></td>
            <td>
                @if ($item->completed_visit_id)
                    <a href="{{ route('visits.show', $item->completed_visit_id) }}">{{ __('schedule.visit') }}</a>
                @else
                    {{ $item->completed_by?->value ?? '—' }}
                @endif
            </td>
            <td>{{ $item->completed_late ? __('schedule.yes') : __('schedule.no') }}</td>
            <td>
                @if ($item->isOpen())
                    @can('record', $item)
                        <form method="POST" action="{{ route('schedules.reschedule', $item) }}" class="mb-1">
                            @csrf
                            <input class="form-control form-control-sm mb-1" type="date" name="due_date" required>
                            <input class="form-control form-control-sm mb-1" name="reason" placeholder="{{ __('schedule.reason') }}" required>
                            <button class="btn btn-sm btn-outline-primary">{{ __('schedule.reschedule') }}</button>
                        </form>
                        <form method="POST" action="{{ route('schedules.complete', $item) }}" class="mb-1">
                            @csrf
                            <input class="form-control form-control-sm mb-1" type="date" name="completed_on" required>
                            <input class="form-control form-control-sm mb-1" name="note" placeholder="{{ __('schedule.note') }}" required>
                            <button class="btn btn-sm btn-outline-success">{{ __('schedule.mark_completed') }}</button>
                        </form>
                    @endcan
                    @can('cancel', $item)
                        <form method="POST" action="{{ route('schedules.cancel', $item) }}">
                            @csrf
                            <input class="form-control form-control-sm mb-1" name="note" placeholder="{{ __('schedule.note') }}" required>
                            <button class="btn btn-sm btn-outline-danger">{{ __('schedule.cancel') }}</button>
                        </form>
                    @endcan
                @endif
            </td>
        </tr>
    @endforeach
</x-table>
