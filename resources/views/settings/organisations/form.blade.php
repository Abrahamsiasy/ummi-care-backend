@extends('layouts.app')
@section('title', __('settings.organisations'))
@section('content')
    <x-card :title="$organisation->exists ? __('settings.edit') : __('settings.create')">
        <form method="POST" action="{{ $organisation->exists ? route('settings.organisations.update', $organisation) : route('settings.organisations.store') }}">
            @csrf
            @if ($organisation->exists) @method('PUT') @endif
            <x-form.input name="name" :label="__('settings.organisation_name')" :value="$organisation->name" required />
            <x-form.select name="type" :label="__('settings.type')" :options="collect(\App\Enums\OrganisationType::cases())->mapWithKeys(fn ($c) => [$c->value => __('settings.organisation_type_'.$c->value)])" :value="$organisation->type?->value" />
            <x-form.input name="contact_person" :label="__('settings.contact_person')" :value="$organisation->contact_person" />
            <x-form.input name="email" type="email" :label="__('settings.organisation_email')" :value="$organisation->email" />
            <x-form.input name="phone" :label="__('settings.organisation_phone')" :value="$organisation->phone" />
            <x-form.select name="status" :label="__('settings.status')" :options="collect(\App\Enums\OrganisationStatus::cases())->mapWithKeys(fn ($c) => [$c->value => __('settings.organisation_status_'.$c->value)])" :value="$organisation->status?->value" />
            <x-form.select name="billing_plan" :label="__('settings.billing_plan')" :options="collect(\App\Enums\BillingPlan::cases())->mapWithKeys(fn ($c) => [$c->value => __('settings.billing_plan_'.$c->value)])" :value="$organisation->billing_plan?->value" />
            <x-form.input name="contract_start" type="date" :label="__('settings.contract_start')" :value="$organisation->contract_start?->format('Y-m-d')" />
            <x-form.input name="contract_end" type="date" :label="__('settings.contract_end')" :value="$organisation->contract_end?->format('Y-m-d')" />
            <div class="mb-3">
                <label class="form-label" for="notes">{{ __('settings.notes') }}</label>
                <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3">{{ old('notes', $organisation->notes) }}</textarea>
                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
