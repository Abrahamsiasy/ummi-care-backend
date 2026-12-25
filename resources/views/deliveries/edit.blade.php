@extends('layouts.app')
@section('title', __('babies.record_delivery'))
@section('content')
    <x-card :title="__('babies.record_delivery').' · '.$delivery->mother->displayName()">
        <form method="POST" action="{{ route('deliveries.update', $delivery) }}">
            @csrf
            @method('PUT')
            <x-form.input name="delivery_date" type="date" :label="__('babies.delivery_date')" :value="$delivery->delivery_date?->toDateString()" />
            <x-form.input name="delivery_time" type="time" :label="__('babies.delivery_time')" :value="$delivery->delivery_time" />
            <x-form.select name="place_type" :label="__('babies.place')" :options="collect($places)->mapWithKeys(fn ($item) => [$item->value => $item->value])" :value="$delivery->place_type->value" />
            <x-form.select name="facility_id" :label="__('mothers.clinic')" :options="$facilities->pluck('name', 'id')" :value="$delivery->facility_id" :placeholder="__('mothers.none')" />
            <x-form.input name="place_other_text" :label="__('babies.place')" :value="$delivery->place_other_text" />
            <x-form.select name="attendant_type" :label="__('babies.attendant')" :options="collect($attendants)->mapWithKeys(fn ($item) => [$item->value => $item->value])" :value="$delivery->attendant_type->value" />
            <x-form.select name="attended_by_user_id" :label="__('mothers.primary_midwife')" :options="$midwives->pluck('name', 'id')" :value="$delivery->attended_by_user_id" :placeholder="__('mothers.none')" />
            <x-form.select name="delivery_mode" :label="__('babies.mode')" :options="collect($modes)->mapWithKeys(fn ($item) => [$item->value => $item->value])" :value="$delivery->delivery_mode->value" />
            <x-form.select name="mother_outcome" :label="__('babies.outcome')" :options="collect($outcomes)->mapWithKeys(fn ($item) => [$item->value => $item->value])" :value="$delivery->mother_outcome->value" />
            <x-form.input name="mother_death_date" type="date" :label="__('babies.death_date')" :value="$delivery->mother_death_date?->toDateString()" />
            <x-form.select name="source" :label="__('babies.source')" :options="collect($sources)->mapWithKeys(fn ($item) => [$item->value => $item->value])" :value="$delivery->source->value" />
            <button class="btn btn-primary">{{ __('mothers.saved') }}</button>
        </form>
    </x-card>
@endsection
