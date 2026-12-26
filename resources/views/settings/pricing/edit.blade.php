@extends('layouts.app')
@section('title', __('settings.pricing'))
@section('content')
    <x-card :title="__('settings.pricing')">
        <p class="text-body-secondary">{{ __('settings.pricing_help') }}</p>
        <form method="POST" action="{{ route('settings.pricing.update') }}">
            @csrf
            @method('PUT')
            <x-form.input name="currency" :label="__('settings.pricing_currency')" :value="$pricing['currency']" maxlength="3" />
            <x-form.input name="per_clinic_month" type="number" step="0.01" min="0" :label="__('settings.pricing_per_clinic')" :value="$pricing['per_clinic_month']" />
            <x-form.input name="per_mother_month" type="number" step="0.01" min="0" :label="__('settings.pricing_per_mother')" :value="$pricing['per_mother_month']" />
            <x-form.input name="setup_fee" type="number" step="0.01" min="0" :label="__('settings.pricing_setup_fee')" :value="$pricing['setup_fee']" />
            <x-form.input name="sms_per_message" type="number" step="0.01" min="0" :label="__('settings.pricing_sms')" :value="$pricing['sms_per_message']" />
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
