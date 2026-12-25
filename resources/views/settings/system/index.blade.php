@extends('layouts.app')
@section('title', __('settings.system'))
@section('content')
    <x-card :title="__('settings.branding')" class="mb-3">
        @if ($contrastWarning)
            <div class="alert alert-warning">{{ $contrastWarning }}</div>
        @endif
        <form method="POST" action="{{ route('settings.system.branding') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <x-form.input name="app_name" label="App name" :value="$branding['app_name']" required />
            <div class="mb-3">
                <label class="form-label">Primary colour</label>
                <input class="form-control form-control-color" type="color" name="primary_color" value="{{ $branding['primary_color'] }}">
            </div>
            <div class="mb-3">
                <label class="form-label">Sidebar colour</label>
                <input class="form-control form-control-color" type="color" name="sidebar_color" value="{{ $branding['sidebar_color'] }}">
            </div>
            <x-form.input name="logo" type="file" label="Logo" />
            <x-form.input name="favicon" type="file" label="Favicon" />
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
        <form class="mt-3" method="POST" action="{{ route('settings.system.branding.reset') }}">
            @csrf
            <x-button variant="secondary">{{ __('settings.reset_branding') }}</x-button>
        </form>
    </x-card>

    <form method="POST" action="{{ route('settings.system.update') }}">
        @csrf
        @method('PUT')
        @foreach ($groups as $group => $settings)
            @continue($group === 'branding')
            <x-card :title="ucfirst($group)" class="mb-3">
                @foreach ($settings as $setting)
                    <div class="mb-3">
                        <label class="form-label">{{ $setting->key }}</label>
                        <input class="form-control" name="settings[{{ $setting->key }}]" value="{{ is_array($setting->value) ? json_encode($setting->value) : $setting->value }}">
                        <div class="form-text">{{ $setting->description }}</div>
                    </div>
                @endforeach
            </x-card>
        @endforeach
        <x-button>{{ __('settings.save') }}</x-button>
    </form>
@endsection
