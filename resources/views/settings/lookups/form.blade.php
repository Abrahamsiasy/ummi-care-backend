@extends('layouts.app')
@section('title', \App\Support\LookupRegistry::label($list))
@section('content')
    <x-card>
        <form method="POST" action="{{ $record->exists ? route('settings.lookups.update', [$list, $record->id]) : route('settings.lookups.store', $list) }}">
            @csrf
            @if ($record->exists) @method('PUT') @endif
            @if ($record->exists)
                <p>Code: {{ $record->code }}</p>
                <input type="hidden" name="code" value="{{ $record->code }}">
            @else
                <x-form.input name="code" label="Code" required />
            @endif
            <x-form.input name="name" label="Name" :value="$record->name" required />
            @foreach ($extraFields ?? [] as $field => $meta)
                @if ($meta['type'] === 'bool')
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $record->{$field}))>
                        <label class="form-check-label">{{ str_replace('_', ' ', $field) }}</label>
                    </div>
                @elseif ($meta['type'] === 'select')
                    <x-form.select :name="$field" :label="str_replace('_', ' ', $field)" :options="collect($meta['options'])->mapWithKeys(fn ($o) => [$o => $o])" :value="is_object($record->{$field}) ? $record->{$field}->value : $record->{$field}" />
                @else
                    <x-form.input :name="$field" :label="str_replace('_', ' ', $field)" :value="$record->{$field}" />
                @endif
            @endforeach
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $record->is_active ?? true))>
                <label class="form-check-label">Active</label>
            </div>
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
