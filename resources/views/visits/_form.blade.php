@php
    $visit = $visit ?? null;
    $typeValue = old('visit_type', $visit?->visit_type?->value ?? $type->value);
@endphp
<input type="hidden" name="visit_type" value="{{ $typeValue }}">
@if ($mother)
    <input type="hidden" name="mother_id" value="{{ $mother->id }}">
@else
    <div class="mb-3">
        <label class="form-label">{{ __('visits.mother') }}</label>
        <select class="form-select" name="mother_id" required>
            @foreach ($mothers as $row)
                <option value="{{ $row->id }}">{{ $row->displayName() }} · {{ $row->mother_number }}</option>
            @endforeach
        </select>
    </div>
@endif
@if (in_array($typeValue, ['baby_checkup', 'sick_baby'], true))
    <div class="mb-3">
        <label class="form-label">{{ __('visits.baby') }}</label>
        <select class="form-select" name="baby_id" required>
            @foreach ($babies as $row)
                <option value="{{ $row->id }}" @selected(($baby?->id ?? old('baby_id')) == $row->id)>{{ $row->displayName() }}</option>
            @endforeach
        </select>
    </div>
@endif
<div class="row">
    <div class="col-md-3"><x-form.input name="visit_date" type="date" :label="__('visits.date')" :value="old('visit_date', $visit?->visit_date?->toDateString() ?? $visitDate)" required /></div>
    <div class="col-md-3"><x-form.input name="visit_time" type="time" :label="__('visits.time')" :value="old('visit_time', $visit?->visit_time)" /></div>
    <div class="col-md-3">
        <x-form.select name="location_type" :label="__('visits.location')" :options="['facility' => 'facility', 'home' => 'home', 'outreach' => 'outreach']" :value="old('location_type', $visit?->location_type?->value ?? 'facility')" />
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ __('visits.facility') }}</label>
        <select class="form-select" name="facility_id">
            <option value=""></option>
            @foreach ($facilities as $facility)
                <option value="{{ $facility->id }}" @selected(old('facility_id', $visit?->facility_id ?? $mother?->facility_id) == $facility->id)>{{ $facility->name }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('visits.schedule_item') }}</label>
    <select class="form-select" name="schedule_item_id">
        <option value=""></option>
        @foreach ($scheduleItems as $item)
            <option value="{{ $item->id }}" @selected(old('schedule_item_id', $visit?->schedule_item_id) == $item->id)>{{ $item->label }} · {{ $item->due_date?->toDateString() }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('visits.performer') }}</label>
    <select class="form-select mb-2" name="performed_by_user_id">
        <option value=""></option>
        @foreach ($staff as $user)
            <option value="{{ $user->id }}" @selected(old('performed_by_user_id', $visit?->performed_by_user_id ?? auth()->id()) == $user->id)>{{ $user->displayName() }}</option>
        @endforeach
    </select>
    <input class="form-control" name="performed_by_name" value="{{ old('performed_by_name', $visit?->performed_by_name) }}" placeholder="{{ __('visits.performer') }}">
</div>

@if (in_array($typeValue, ['anc', 'sick_mother'], true) && ($typeValue === 'anc' || $sickUsesAnc))
    <h5>{{ __('visits.vitals') }}</h5>
    <div class="row">
        <div class="col-md-2"><x-form.input name="anc[bp_systolic]" :label="'BP systolic'" :value="old('anc.bp_systolic', $visit?->ancDetail?->bp_systolic)" /></div>
        <div class="col-md-2"><x-form.input name="anc[bp_diastolic]" :label="'BP diastolic'" :value="old('anc.bp_diastolic', $visit?->ancDetail?->bp_diastolic)" /></div>
        <div class="col-md-2"><x-form.input name="anc[pulse_bpm]" :label="'Pulse'" :value="old('anc.pulse_bpm', $visit?->ancDetail?->pulse_bpm)" /></div>
        <div class="col-md-2"><x-form.input name="anc[temperature_c]" :label="'Temp'" :value="old('anc.temperature_c', $visit?->ancDetail?->temperature_c)" /></div>
        <div class="col-md-2"><x-form.input name="anc[weight_kg]" :label="'Weight kg'" :value="old('anc.weight_kg', $visit?->ancDetail?->weight_kg)" /></div>
        <div class="col-md-2"><x-form.input name="anc[fundal_height_cm]" :label="'Fundal height'" :value="old('anc.fundal_height_cm', $visit?->ancDetail?->fundal_height_cm)" /></div>
    </div>
    @if ($typeValue === 'anc')
        @for ($i = 1; $i <= $fetusCount; $i++)
            <div class="border rounded p-2 mb-2">
                <strong>{{ __('visits.fetal') }} {{ $i }}</strong>
                <input type="hidden" name="fetal_observations[{{ $i }}][fetus_number]" value="{{ $i }}">
                <x-form.input name="fetal_observations[{{ $i }}][heart_rate_bpm]" :label="'Heart rate'" />
            </div>
        @endfor
    @endif
@endif

@if ($typeValue === 'pnc_mother' || ($typeValue === 'sick_mother' && ! $sickUsesAnc))
    <h5>{{ __('visits.vitals') }}</h5>
    <div class="row">
        <div class="col-md-2"><x-form.input name="pnc[bp_systolic]" :label="'BP systolic'" :value="old('pnc.bp_systolic', $visit?->pncDetail?->bp_systolic)" /></div>
        <div class="col-md-2"><x-form.input name="pnc[bp_diastolic]" :label="'BP diastolic'" :value="old('pnc.bp_diastolic', $visit?->pncDetail?->bp_diastolic)" /></div>
        <div class="col-md-2"><x-form.input name="pnc[pulse_bpm]" :label="'Pulse'" :value="old('pnc.pulse_bpm', $visit?->pncDetail?->pulse_bpm)" /></div>
        <div class="col-md-2"><x-form.input name="pnc[temperature_c]" :label="'Temp'" :value="old('pnc.temperature_c', $visit?->pncDetail?->temperature_c)" /></div>
    </div>
    @if ($typeValue === 'pnc_mother')
        <p>{{ __('visits.mood_question') }}</p>
        <select class="form-select mb-2" name="pnc[mood_concern]"><option value=""></option><option value="1">Yes</option><option value="0">No</option></select>
        @if (auth()->user()->can('health.view_sensitive'))
            <x-form.input name="pnc[mood_notes]" :label="'Mood notes'" />
            <x-form.input name="pnc[family_planning_method]" :label="'Family planning method'" />
        @endif
    @endif
@endif

@if (in_array($typeValue, ['baby_checkup', 'sick_baby'], true))
    <h5>{{ __('visits.vitals') }}</h5>
    <x-form.select name="baby_checkup[feeding_type]" :label="'Feeding'" :options="['exclusive_breastfeeding' => 'exclusive_breastfeeding', 'mixed' => 'mixed', 'replacement_only' => 'replacement_only', 'not_feeding' => 'not_feeding', 'unknown' => 'unknown']" :value="old('baby_checkup.feeding_type', $visit?->babyCheckupDetail?->feeding_type?->value)" />
    <div class="row">
        <div class="col-md-3"><x-form.input name="baby_checkup[temperature_c]" :label="'Temp'" /></div>
        <div class="col-md-3"><x-form.input name="baby_checkup[respiratory_rate]" :label="'Breathing'" /></div>
        <div class="col-md-3"><x-form.input name="growth[weight_kg]" :label="'Weight kg'" /></div>
        <div class="col-md-3"><x-form.input name="growth[length_cm]" :label="'Length cm'" /></div>
    </div>
@endif

<h5>{{ __('visits.danger_signs') }}</h5>
@foreach ($dangerSigns as $sign)
    <div class="form-check">
        <input type="hidden" name="danger_signs[{{ $sign->id }}][danger_sign_id]" value="{{ $sign->id }}">
        <select class="form-select mb-2" name="danger_signs[{{ $sign->id }}][present]" required>
            <option value="">{{ $sign->translatedName() }}</option>
            <option value="1">Yes</option>
            <option value="0">No</option>
        </select>
    </div>
@endforeach

<h5>{{ __('visits.labs') }}</h5>
<div class="row mb-2">
    <div class="col-md-4">
        <select class="form-select" name="lab_results[0][lab_test_type_id]">
            <option value=""></option>
            @foreach ($labTypes as $lab)
                <option value="{{ $lab->id }}">{{ $lab->translatedName() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3"><input class="form-control" name="lab_results[0][result_value]" placeholder="Result"></div>
    <div class="col-md-3"><input class="form-control" name="lab_results[0][result_numeric]" placeholder="Numeric"></div>
    <div class="col-md-2"><input class="form-control" type="date" name="lab_results[0][test_date]" value="{{ $visitDate }}"></div>
    <input type="hidden" name="lab_results[0][performed_at]" value="point_of_care">
</div>
<p class="text-body-secondary">{{ __('visits.consider_referral') }}</p>

<h5>{{ __('visits.vaccines') }}</h5>
<div class="row mb-2">
    <div class="col-md-4">
        <select class="form-select" name="vaccinations[0][vaccine_id]">
            <option value=""></option>
            @foreach ($vaccines as $vaccine)
                <option value="{{ $vaccine->id }}">{{ $vaccine->translatedName() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><input class="form-control" name="vaccinations[0][dose_number]" placeholder="{{ __('visits.dose') }}"></div>
    <div class="col-md-3"><input class="form-control" name="vaccinations[0][batch_number]" placeholder="{{ __('visits.batch') }}"></div>
</div>

<h5>{{ __('visits.medicines') }}</h5>
<select class="form-select mb-2" name="medications[0][medication_catalog_id]">
    <option value=""></option>
    @foreach ($medicationsCatalog as $med)
        <option value="{{ $med->id }}">{{ $med->translatedName() }}</option>
    @endforeach
</select>

<h5>{{ __('visits.referral') }}</h5>
<select class="form-select mb-2" name="referral[referral_reason_id]">
    <option value=""></option>
    @foreach ($referralReasons as $reason)
        <option value="{{ $reason->id }}">{{ $reason->translatedName() }}</option>
    @endforeach
</select>
<select class="form-select mb-2" name="referral[to_facility_id]">
    <option value=""></option>
    @foreach ($facilities as $facility)
        <option value="{{ $facility->id }}">{{ $facility->name }}</option>
    @endforeach
</select>
<input class="form-control mb-2" name="referral[to_other_text]" placeholder="{{ __('visits.destination') }}">
<select class="form-select mb-2" name="referral[urgency]"><option value="routine">routine</option><option value="urgent">urgent</option><option value="emergency">emergency</option></select>
<x-form.input name="referral_skip_reason" :label="__('visits.skip_referral')" />

<h5>{{ __('visits.counselling') }}</h5>
@foreach ($counsellingTopics as $topic)
    <label class="me-2"><input type="checkbox" name="counselling_topics[]" value="{{ $topic }}"> {{ $topic }}</label>
@endforeach
<x-form.input name="next_visit_date" type="date" :label="__('visits.next_visit')" :value="old('next_visit_date', $visit?->next_visit_date?->toDateString())" />
<x-form.input name="advice_given" :label="__('visits.advice')" :value="old('advice_given', $visit?->advice_given)" />
<x-form.input name="notes" :label="__('visits.notes')" :value="old('notes', $visit?->notes)" />
@if (! empty($locked))
    <x-form.input name="amendment_reason" :label="__('visits.amendment_reason')" required />
@endif
