@extends('layouts.app')
@section('title', __('settings.clinics'))
@section('content')
    <x-card :title="$facility->exists ? __('settings.edit') : __('settings.create')">
        <form method="POST" action="{{ $facility->exists ? route('settings.facilities.update', $facility) : route('settings.facilities.store') }}">
            @csrf
            @if ($facility->exists) @method('PUT') @endif
            <x-form.input name="name" label="Name" :value="$facility->name" required />
            <x-form.input name="code" label="Code" :value="$facility->code" required />
            <x-form.select name="facility_type_id" label="Type" :options="$types->pluck('name', 'id')" :value="$facility->facility_type_id" />
            <x-form.select name="area_id" label="Area" :options="$areas->pluck('name', 'id')" :value="$facility->area_id" />
            <x-form.select name="ownership" label="Ownership" :options="collect(\App\Enums\FacilityOwnership::cases())->mapWithKeys(fn ($c) => [$c->value => $c->value])" :value="$facility->ownership?->value" />
            <x-form.select name="partner_organization_id" label="Partner" :options="$partners->pluck('name', 'id')" :value="$facility->partner_organization_id" placeholder="None" />
            @can('organisations.manage')
                <x-form.select name="organisation_id" :label="__('settings.organisations')" :options="$organisations->pluck('name', 'id')" :value="$facility->organisation_id" :placeholder="__('settings.none')" />
            @endcan
            <x-form.input name="phone" label="Phone" :value="$facility->phone" />
            <x-form.input name="latitude" label="Latitude" :value="$facility->latitude" />
            <x-form.input name="longitude" label="Longitude" :value="$facility->longitude" />
            <x-form.select name="status" label="Status" :options="collect(\App\Enums\FacilityStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->value])" :value="$facility->status?->value" />
            <div class="mb-3">
                <label class="form-label">Services</label>
                @foreach ($services as $service)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="service_type_ids[]" value="{{ $service->id }}" @checked($facility->services->contains($service->id))>
                        <label class="form-check-label">{{ $service->name }}</label>
                    </div>
                @endforeach
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="is_referral_facility" value="1" @checked($facility->is_referral_facility)>
                <label class="form-check-label">Referral facility</label>
            </div>
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
