@extends('layouts.app')
@section('title', __('visits.referrals'))
@section('content')
    <x-card :title="__('visits.referrals')">
        <p>{{ __('visits.mother') }}: {{ $referral->mother?->displayName() }}</p>
        <p>{{ __('visits.destination') }}: {{ $referral->toFacility?->name ?? $referral->to_other_text }}</p>
        <p>{{ __('visits.status') }}: {{ $referral->status->value }}</p>
        <p>{{ __('visits.urgency') }}: {{ $referral->urgency->value }}</p>
        @if ($referral->outcome)
            <p>{{ __('visits.outcome') }}: {{ $referral->outcome->value }}</p>
        @endif
        @can('update', $referral)
            <form method="POST" action="{{ route('referrals.update', $referral) }}" class="mb-3">
                @csrf
                @method('PUT')
                <select class="form-select mb-2" name="status">
                    <option value="arrived">arrived</option>
                    <option value="not_arrived">not_arrived</option>
                    <option value="declined">declined</option>
                    <option value="unknown">unknown</option>
                </select>
                <label class="form-label">{{ __('visits.confirmation_date') }}</label>
                <input class="form-control mb-2" type="datetime-local" name="confirmed_at">
                <input class="form-control mb-2" name="notes" placeholder="{{ __('visits.notes') }}">
                <button class="btn btn-primary">{{ __('visits.update_status') }}</button>
            </form>
            @if ($referral->status->value === 'arrived' && ! $referral->closed_at)
                <form method="POST" action="{{ route('referrals.update', $referral) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="status" value="arrived">
                    <select class="form-select mb-2" name="outcome">
                        @foreach ($outcomes as $outcome)<option value="{{ $outcome->value }}">{{ $outcome->value }}</option>@endforeach
                    </select>
                    <button class="btn btn-outline-primary">{{ __('visits.record_outcome') }}</button>
                </form>
            @endif
        @endcan
        @if ($referral->outcome?->value === 'delivered')
            <a href="{{ route('deliveries.create', $referral->mother) }}">{{ __('visits.record_delivery') }}</a>
        @endif
        @if ($referral->outcome?->value === 'died')
            <p>{{ __('visits.change_status') }}</p>
        @endif
    </x-card>
@endsection
