@extends('layouts.app')
@section('title', __('settings.areas'))
@section('content')
    <x-card :title="$area->exists ? __('settings.edit') : __('settings.create')">
        <form method="POST" action="{{ $area->exists ? route('settings.areas.update', $area) : route('settings.areas.store') }}">
            @csrf
            @if ($area->exists) @method('PUT') @endif
            <x-form.input name="name" :label="'Name'" :value="$area->name" required />
            <x-form.select name="level" :label="'Level'" :options="collect($levels)->mapWithKeys(fn ($l) => [$l => $l])" :value="$area->level?->value" />
            <x-form.select name="parent_id" :label="'Parent'" :options="$parents->pluck('name', 'id')" :value="$area->parent_id" placeholder="None" />
            <x-form.input name="code" :label="'Code'" :value="$area->code" />
            <x-form.input name="latitude" :label="'Latitude'" :value="$area->latitude" />
            <x-form.input name="longitude" :label="'Longitude'" :value="$area->longitude" />
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $area->is_active ?? true))>
                <label class="form-check-label">Active</label>
            </div>
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
        @if ($area->exists)
            <form class="mt-3" method="POST" action="{{ route('settings.areas.deactivate', $area) }}">
                @csrf
                <x-button variant="secondary">{{ __('settings.deactivate') }}</x-button>
            </form>
            <div class="mt-3">
                <x-confirm-delete :action="route('settings.areas.destroy', $area)" />
            </div>
        @endif
    </x-card>
@endsection
