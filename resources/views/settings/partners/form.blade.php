@extends('layouts.app')
@section('title', __('settings.partners'))
@section('content')
    <x-card>
        <form method="POST" action="{{ $partner->exists ? route('settings.partners.update', $partner) : route('settings.partners.store') }}">
            @csrf
            @if ($partner->exists) @method('PUT') @endif
            <x-form.input name="name" label="Name" :value="$partner->name" required />
            <x-form.select name="type" label="Type" :options="collect(\App\Enums\PartnerType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->value])" :value="$partner->type?->value" />
            <x-form.input name="contact_name" label="Contact name" :value="$partner->contact_name" />
            <x-form.input name="contact_email" label="Contact email" :value="$partner->contact_email" />
            <x-form.input name="country" label="Country" :value="$partner->country" />
            <x-form.select name="status" label="Status" :options="collect(\App\Enums\PartnerStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->value])" :value="$partner->status?->value" />
            <div class="mb-3">
                <label class="form-label">Areas</label>
                @foreach ($areas as $area)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="area_ids[]" value="{{ $area->id }}" @checked($partner->exists && $partner->areas->contains($area->id))>
                        <label class="form-check-label">{{ $area->name }}</label>
                    </div>
                @endforeach
            </div>
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
