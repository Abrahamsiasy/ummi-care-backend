@extends('layouts.app')
@section('title', __('visits.joint'))
@section('content')
    <x-card :title="__('visits.joint')">
        <form method="POST" action="{{ route('visits.joint.store') }}">
            @csrf
            <input type="hidden" name="mother_id" value="{{ $mother->id }}">
            <input type="hidden" name="visit_type" value="pnc_mother">
            <x-form.input name="visit_date" type="date" :label="__('visits.date')" :value="now()->toDateString()" required />
            <x-form.select name="location_type" :label="__('visits.location')" :options="['facility' => 'facility', 'home' => 'home', 'outreach' => 'outreach']" value="facility" />
            <select class="form-select mb-3" name="facility_id">
                @foreach ($facilities as $facility)
                    <option value="{{ $facility->id }}" @selected($mother->facility_id == $facility->id)>{{ $facility->name }}</option>
                @endforeach
            </select>
            <input type="hidden" name="performed_by_user_id" value="{{ auth()->id() }}">
            <h5>{{ __('visits.mother') }}</h5>
            <div class="row">
                <div class="col-md-3"><x-form.input name="mother[pnc][bp_systolic]" label="BP systolic" /></div>
                <div class="col-md-3"><x-form.input name="mother[pnc][bp_diastolic]" label="BP diastolic" /></div>
            </div>
            @foreach ($motherSigns as $sign)
                <input type="hidden" name="mother[danger_signs][{{ $sign->id }}][danger_sign_id]" value="{{ $sign->id }}">
                <select class="form-select mb-2" name="mother[danger_signs][{{ $sign->id }}][present]" required>
                    <option value="">{{ $sign->translatedName() }}</option>
                    <option value="1">Yes</option>
                    <option value="0">No</option>
                </select>
            @endforeach
            @foreach ($mother->babies as $baby)
                @continue($baby->status->value !== 'alive')
                <h5>{{ $baby->displayName() }}</h5>
                <input type="hidden" name="babies[{{ $baby->id }}][baby_id]" value="{{ $baby->id }}">
                <x-form.select name="babies[{{ $baby->id }}][baby_checkup][feeding_type]" label="Feeding" :options="['exclusive_breastfeeding' => 'exclusive_breastfeeding', 'mixed' => 'mixed', 'unknown' => 'unknown']" value="exclusive_breastfeeding" />
                @foreach ($babySigns[$baby->id] ?? [] as $sign)
                    <input type="hidden" name="babies[{{ $baby->id }}][danger_signs][{{ $sign->id }}][danger_sign_id]" value="{{ $sign->id }}">
                    <select class="form-select mb-2" name="babies[{{ $baby->id }}][danger_signs][{{ $sign->id }}][present]" required>
                        <option value="">{{ $sign->translatedName() }}</option>
                        <option value="1">Yes</option>
                        <option value="0">No</option>
                    </select>
                @endforeach
            @endforeach
            <button class="btn btn-primary">{{ __('visits.save') }}</button>
        </form>
    </x-card>
@endsection
