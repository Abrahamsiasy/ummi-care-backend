@extends('layouts.app')
@section('title', __('schedule.worklist'))
@section('content')
    <x-card :title="__('schedule.worklist')">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-2">
                <select class="form-select" name="facility_id">
                    <option value="">{{ __('schedule.clinic') }}</option>
                    @foreach ($facilities as $facility)
                        <option value="{{ $facility->id }}" @selected(request('facility_id') == $facility->id)>{{ $facility->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="midwife_id">
                    <option value="">{{ __('schedule.midwife') }}</option>
                    @foreach ($midwives as $midwife)
                        <option value="{{ $midwife->id }}" @selected(request('midwife_id') == $midwife->id)>{{ $midwife->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">{{ __('schedule.status') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="event_type">
                    <option value="">{{ __('schedule.event_type') }}</option>
                    @foreach ($eventTypes as $type)
                        <option value="{{ $type->value }}" @selected(request('event_type') === $type->value)>{{ $type->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input class="form-control" type="date" name="from" value="{{ request('from') }}"></div>
            <div class="col-md-2"><input class="form-control" type="date" name="to" value="{{ request('to') }}"></div>
            <div class="col-md-2 form-check mt-2">
                <input class="form-check-input" type="checkbox" name="high_risk" value="1" @checked(request()->boolean('high_risk'))>
                <label class="form-check-label">{{ __('schedule.high_risk') }}</label>
            </div>
            <div class="col-md-2"><button class="btn btn-primary">{{ __('settings.filter') }}</button></div>
        </form>
        <x-table :headers="[__('schedule.mother_or_baby'), __('schedule.label'), __('schedule.due_date'), __('schedule.window'), __('schedule.days_overdue'), __('schedule.phone_available'), __('schedule.follow_up_status'), __('schedule.visit')]" :paginator="$items" :empty="$items->isEmpty()">
            @foreach ($items as $item)
                @php
                    $overdue = $item->status->value === 'missed' && $item->window_end
                        ? \App\Support\Today::date()->diffInDays($item->window_end)
                        : 0;
                @endphp
                <tr>
                    <td>
                        @if ($item->baby)
                            <a href="{{ route('babies.show', [$item->baby, 'tab' => 'schedule']) }}">{{ $item->baby->displayName() }}</a>
                        @else
                            <a href="{{ route('mothers.show', [$item->mother, 'tab' => 'schedule']) }}">{{ $item->mother?->displayName() }}</a>
                        @endif
                    </td>
                    <td>{{ $item->label }}</td>
                    <td>{{ $item->due_date?->toDateString() }}</td>
                    <td>{{ $item->window_end?->toDateString() }}</td>
                    <td>{{ $overdue }}</td>
                    <td>{{ $item->mother?->phone_hash ? __('schedule.yes') : __('schedule.no') }}</td>
                    <td>{{ $item->followup?->status?->value ?? '—' }}</td>
                    <td>
                        @if ($item->completed_visit_id)
                            <a href="{{ route('visits.show', $item->completed_visit_id) }}">{{ __('schedule.visit') }}</a>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
