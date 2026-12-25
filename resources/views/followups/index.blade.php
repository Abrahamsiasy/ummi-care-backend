@extends('layouts.app')
@section('title', __('visits.followups'))
@section('content')
    <x-card :title="__('visits.followups')">
        @forelse ($groups as $motherId => $rows)
            @php $mother = $rows->first()->mother; @endphp
            <div class="border rounded p-3 mb-3">
                <h5>
                    <a href="{{ route('mothers.show', $mother) }}">{{ $mother->displayName() }}</a>
                    @if ($mother->is_high_risk)<span class="badge text-bg-danger">{{ __('visits.high_risk') }}</span>@endif
                    @if ($mother->phone_may_be_wrong)<span class="badge text-bg-warning">{{ __('visits.phone_may_be_wrong') }}</span>@endif
                </h5>
                <p>{{ $mother->phone }}</p>
                @foreach ($rows as $followup)
                    @php
                        $windowEnd = $followup->scheduleItem?->window_end;
                        $overdue = ($windowEnd && $today->gt($windowEnd)) ? (int) $today->diffInDays($windowEnd) : 0;
                    @endphp
                    <div class="mb-3">
                        <p>{{ $followup->scheduleItem?->label }} · {{ __('visits.days_overdue') }}: {{ $overdue }}</p>
                        <p>{{ __('visits.attempts') }}: {{ $followup->attempts->count() }}</p>
                        @can('record', $followup)
                            <form method="POST" action="{{ route('followups.attempt', $followup) }}" class="row g-2">
                                @csrf
                                <div class="col-md-3">
                                    <select class="form-select" name="method">
                                        <option value="phone_call">phone_call</option>
                                        <option value="home_visit">home_visit</option>
                                        <option value="sms">sms</option>
                                        <option value="via_contact_person">via_contact_person</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <select class="form-select" name="outcome">
                                        @foreach (['reached_will_come','reached_refused','not_reached','wrong_number','moved_away','delivered_elsewhere','mother_died','baby_died','other'] as $outcome)
                                            <option value="{{ $outcome }}">{{ $outcome }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <select class="form-select" name="missed_visit_reason_id">
                                        <option value=""></option>
                                        @foreach ($reasons as $reason)<option value="{{ $reason->id }}">{{ $reason->translatedName() }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-2"><input class="form-control" type="date" name="new_appointment_date"></div>
                                <div class="col-md-1"><button class="btn btn-primary">{{ __('visits.record_attempt') }}</button></div>
                            </form>
                        @endcan
                    </div>
                @endforeach
            </div>
        @empty
            <p>{{ __('layout.no_records') }}</p>
        @endforelse
    </x-card>
@endsection
