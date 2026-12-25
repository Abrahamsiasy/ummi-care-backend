@extends('layouts.app')
@section('title', __('babies.babies'))
@section('content')
    <x-card :title="__('babies.babies')">
        <form class="row g-2 mb-3" method="GET">
            <div class="col-md-3"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('babies.search') }}"></div>
            <div class="col-md-2">
                <select class="form-select" name="facility_id">
                    <option value="">{{ __('babies.clinic') }}</option>
                    @foreach ($facilities as $facility)
                        <option value="{{ $facility->id }}" @selected(request('facility_id') == $facility->id)>{{ $facility->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="midwife_id">
                    <option value="">{{ __('babies.midwife') }}</option>
                    @foreach ($midwives as $midwife)
                        <option value="{{ $midwife->id }}" @selected(request('midwife_id') == $midwife->id)>{{ $midwife->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="sex">
                    <option value="">{{ __('babies.sex') }}</option>
                    @foreach ($sexes as $sex)
                        <option value="{{ $sex->value }}" @selected(request('sex') === $sex->value)>{{ $sex->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">{{ __('babies.status') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="age_band">
                    <option value="">{{ __('babies.age_band') }}</option>
                    <option value="0_28" @selected(request('age_band') === '0_28')">0-28</option>
                    <option value="29_365" @selected(request('age_band') === '29_365')">29-365</option>
                    <option value="over_1y" @selected(request('age_band') === 'over_1y')">1y+</option>
                </select>
            </div>
            <div class="col-md-2 form-check mt-2">
                <input class="form-check-input" type="checkbox" name="preterm" value="1" id="preterm" @checked(request('preterm'))>
                <label class="form-check-label" for="preterm">{{ __('babies.preterm') }}</label>
            </div>
            <div class="col-md-2 form-check mt-2">
                <input class="form-check-input" type="checkbox" name="low_birth_weight" value="1" id="lbw" @checked(request('low_birth_weight'))>
                <label class="form-check-label" for="lbw">{{ __('babies.low_birth_weight') }}</label>
            </div>
            <div class="col-md-2"><button class="btn btn-outline-primary">{{ __('babies.search') }}</button></div>
        </form>
        <x-table :headers="[__('babies.number'), __('babies.name'), __('babies.age'), __('babies.mother'), __('babies.clinic'), __('babies.weight_trend'), __('babies.next_due'), __('babies.status')]" :paginator="$babies" :empty="$babies->isEmpty()">
            @foreach ($babies as $baby)
                @php
                    $weights = $baby->growthMeasurements->whereNotNull('weight_kg')->values();
                    $trend = $weights->count() >= 2
                        ? (($weights->last()->weight_kg <=> $weights[$weights->count() - 2]->weight_kg) ?: 0)
                        : null;
                @endphp
                <tr>
                    <td><a href="{{ route('babies.show', $baby) }}">{{ $baby->baby_number ?? __('babies.pending_number') }}</a></td>
                    <td>{{ $baby->displayName() }}</td>
                    <td>{{ $baby->ageDays() }} d</td>
                    <td>{{ $baby->mother?->displayName() }}</td>
                    <td>{{ $baby->mother?->facility?->name }}</td>
                    <td>{{ $trend === null ? '—' : ($trend > 0 ? '↑' : ($trend < 0 ? '↓' : '→')) }}</td>
                    <td>—</td>
                    <td>{{ $baby->status->value }}</td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
