@extends('layouts.app')
@section('title', __('visits.referrals'))
@section('content')
    <x-card :title="__('visits.referrals')">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-2">
                <select class="form-select" name="status"><option value="">{{ __('visits.status') }}</option>
                    @foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->value }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="urgency"><option value="">{{ __('visits.urgency') }}</option>
                    @foreach ($urgencies as $urgency)<option value="{{ $urgency->value }}" @selected(request('urgency') === $urgency->value)>{{ $urgency->value }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="facility_id"><option value="">{{ __('visits.facility') }}</option>
                    @foreach ($facilities as $facility)<option value="{{ $facility->id }}" @selected(request('facility_id') == $facility->id)>{{ $facility->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="to_facility_id"><option value="">{{ __('visits.to_facility') }}</option>
                    @foreach ($facilities as $facility)<option value="{{ $facility->id }}" @selected(request('to_facility_id') == $facility->id)>{{ $facility->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2"><input class="form-control" type="date" name="from" value="{{ request('from') }}"></div>
            <div class="col-md-2"><input class="form-control" type="date" name="to" value="{{ request('to') }}"></div>
            <div class="col-md-2 form-check mt-2"><input class="form-check-input" type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue'))> {{ __('visits.overdue') }}</div>
            <div class="col-md-2"><button class="btn btn-primary">{{ __('visits.filter') }}</button></div>
        </form>
        <x-table :headers="[__('visits.mother'), __('visits.destination'), __('visits.urgency'), __('visits.status'), __('visits.date'), '']" :paginator="$referrals" :empty="$referrals->isEmpty()">
            @foreach ($referrals as $referral)
                <tr>
                    <td>{{ $referral->mother?->displayName() }}</td>
                    <td>{{ $referral->toFacility?->name ?? $referral->to_other_text }}</td>
                    <td>{{ $referral->urgency->value }}</td>
                    <td>{{ $referral->status->value }}</td>
                    <td>{{ $referral->referred_at }}</td>
                    <td><a href="{{ route('referrals.show', $referral) }}">{{ __('visits.referrals') }}</a></td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
