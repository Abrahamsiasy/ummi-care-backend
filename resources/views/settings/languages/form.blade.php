@extends('layouts.app')
@section('title', __('settings.languages'))
@section('content')
    <x-card>
        @if (! empty($missing))
            <div class="alert alert-warning">{{ __('settings.language_sms_missing', ['keys' => implode(', ', $missing)]) }}</div>
        @endif
        <form method="POST" action="{{ $language->exists ? route('settings.languages.update', $language) : route('settings.languages.store') }}">
            @csrf
            @if ($language->exists) @method('PUT') @endif
            <x-form.input name="code" label="Code" :value="$language->code" required />
            <x-form.input name="name" label="Name" :value="$language->name" required />
            <x-form.input name="native_name" label="Native name" :value="$language->native_name" />
            <x-form.select name="sms_encoding" label="SMS encoding" :options="['gsm7' => 'gsm7', 'ucs2' => 'ucs2']" :value="$language->sms_encoding?->value" />
            @foreach (['is_rtl' => 'RTL', 'ui_enabled' => 'UI enabled', 'sms_enabled' => 'SMS enabled', 'is_active' => 'Active'] as $field => $label)
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $language->{$field}))>
                    <label class="form-check-label">{{ $label }}</label>
                </div>
            @endforeach
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
