@extends('layouts.app')
@section('title', __('babies.record_delivery'))
@section('content')
    <x-card :title="__('babies.record_delivery').' · '.$mother->displayName()">
        <form method="POST" action="{{ route('deliveries.store', $mother) }}">
            @csrf
            <input type="hidden" name="pregnancy_id" value="{{ $pregnancy->id }}">
            <div class="row">
                <div class="col-md-4"><x-form.input name="delivery_date" type="date" :label="__('babies.delivery_date')" :value="$pregnancy->outcome_date?->toDateString() ?? now()->toDateString()" /></div>
                <div class="col-md-4"><x-form.input name="delivery_time" type="time" :label="__('babies.delivery_time')" /></div>
                <div class="col-md-4">
                    <x-form.select name="place_type" :label="__('babies.place')" :options="collect($places)->mapWithKeys(fn ($item) => [$item->value => $item->value])" />
                </div>
                <div class="col-md-4">
                    <x-form.select name="facility_id" :label="__('mothers.clinic')" :options="$facilities->pluck('name', 'id')" :placeholder="__('mothers.none')" />
                </div>
                <div class="col-md-4"><x-form.input name="place_other_text" :label="__('babies.place')" /></div>
                <div class="col-md-4">
                    <x-form.select name="attendant_type" :label="__('babies.attendant')" :options="collect($attendants)->mapWithKeys(fn ($item) => [$item->value => $item->value])" />
                </div>
                <div class="col-md-4">
                    <x-form.select name="attended_by_user_id" :label="__('mothers.primary_midwife')" :options="$midwives->pluck('name', 'id')" :placeholder="__('mothers.none')" />
                </div>
                <div class="col-md-4">
                    <x-form.select name="delivery_mode" :label="__('babies.mode')" :options="collect($modes)->mapWithKeys(fn ($item) => [$item->value => $item->value])" />
                </div>
                <div class="col-md-4"><x-form.input name="babies_born_count" type="number" :label="__('babies.babies_born')" value="1" /></div>
                <div class="col-md-4">
                    <x-form.select name="mother_outcome" :label="__('babies.outcome')" :options="collect($outcomes)->mapWithKeys(fn ($item) => [$item->value => $item->value])" />
                </div>
                <div class="col-md-4"><x-form.input name="mother_death_date" type="date" :label="__('babies.death_date')" /></div>
                <div class="col-md-4">
                    <x-form.select name="source" :label="__('babies.source')" :options="collect($sources)->mapWithKeys(fn ($item) => [$item->value => $item->value])" :value="$defaultSource->value" />
                </div>
            </div>

            <h5 class="mt-3">{{ __('mothers.complications') }}</h5>
            <div class="row">
                <div class="col-md-6">
                    <x-form.select name="complications[0][complication_type_id]" :label="__('mothers.complications')" :options="$complicationTypes->pluck('name', 'id')" :placeholder="__('mothers.none')" />
                </div>
            </div>

            <h5 class="mt-3">{{ __('mothers.medications') }}</h5>
            <div class="row">
                <div class="col-md-4">
                    <x-form.select name="medications[0][medication_catalog_id]" :label="__('mothers.medications')" :options="$medicationsCatalog->pluck('name', 'id')" :placeholder="__('mothers.none')" />
                </div>
                <div class="col-md-4"><x-form.input name="medications[0][frequency]" :label="__('mothers.medications')" value="single_dose" /></div>
                <div class="col-md-4"><x-form.input name="medications[0][start_date]" type="date" :label="__('babies.delivery_date')" :value="now()->toDateString()" /></div>
            </div>

            <div class="card mb-3">
                <div class="card-header">{{ __('babies.babies') }} 1</div>
                <div class="card-body row">
                    <div class="col-md-3"><x-form.select name="babies[0][birth_outcome]" :label="__('babies.birth_outcome')" :options="collect($birthOutcomes)->mapWithKeys(fn ($item) => [$item->value => $item->value])" /></div>
                    <div class="col-md-3"><x-form.select name="babies[0][sex]" :label="__('babies.sex')" :options="collect($sexes)->mapWithKeys(fn ($item) => [$item->value => $item->value])" /></div>
                    <div class="col-md-3"><x-form.input name="babies[0][first_name]" :label="__('mothers.first_name')" /></div>
                    <div class="col-md-3"><x-form.input name="babies[0][birth_weight_g]" type="number" :label="__('babies.birth_weight')" /></div>
                    <div class="col-md-3"><x-form.input name="babies[0][gestation_weeks_at_birth]" type="number" :label="__('babies.gestation')" /></div>
                    <div class="col-md-3"><x-form.select name="babies[0][current_feeding_type]" :label="__('babies.feeding')" :options="collect($feedingTypes)->mapWithKeys(fn ($item) => [$item->value => $item->value])" value="unknown" /></div>
                    <div class="col-md-3"><x-form.input name="babies[0][apgar_1min]" type="number" label="APGAR 1" /></div>
                    <div class="col-md-3"><x-form.input name="babies[0][apgar_5min]" type="number" label="APGAR 5" /></div>
                    <div class="col-md-3 form-check mt-4">
                        <input class="form-check-input" type="checkbox" name="babies[0][birth_defects_present]" value="1" id="defects0">
                        <label class="form-check-label" for="defects0">{{ __('babies.birth_defects') }}</label>
                    </div>
                    <div class="col-md-3"><x-form.select name="babies[0][congenital_condition_type_id]" :label="__('babies.congenital_condition')" :options="$congenitalTypes->pluck('name', 'id')" :placeholder="__('mothers.none')" /></div>
                    <div class="col-md-4"><x-form.input name="babies[0][caregiver_name]" :label="__('babies.caregiver_name')" /></div>
                    <div class="col-md-4"><x-form.input name="babies[0][caregiver_relationship]" :label="__('babies.caregiver_relationship')" /></div>
                    <div class="col-md-4"><x-form.input name="babies[0][caregiver_phone]" :label="__('babies.caregiver_phone')" /></div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">{{ __('babies.add_baby') }}</div>
                <div class="card-body row">
                    <div class="col-md-3"><x-form.select name="babies[1][birth_outcome]" :label="__('babies.birth_outcome')" :options="collect($birthOutcomes)->mapWithKeys(fn ($item) => [$item->value => $item->value])" :placeholder="__('mothers.none')" /></div>
                    <div class="col-md-3"><x-form.select name="babies[1][sex]" :label="__('babies.sex')" :options="collect($sexes)->mapWithKeys(fn ($item) => [$item->value => $item->value])" :placeholder="__('mothers.none')" /></div>
                    <div class="col-md-3"><x-form.input name="babies[1][birth_weight_g]" type="number" :label="__('babies.birth_weight')" /></div>
                    <div class="col-md-3"><x-form.select name="babies[1][current_feeding_type]" :label="__('babies.feeding')" :options="collect($feedingTypes)->mapWithKeys(fn ($item) => [$item->value => $item->value])" :placeholder="__('mothers.none')" /></div>
                    <div class="col-md-4"><x-form.input name="babies[1][caregiver_name]" :label="__('babies.caregiver_name')" /></div>
                    <div class="col-md-4"><x-form.input name="babies[1][caregiver_relationship]" :label="__('babies.caregiver_relationship')" /></div>
                </div>
            </div>

            <button class="btn btn-primary">{{ __('babies.record_delivery') }}</button>
        </form>
    </x-card>
@endsection
