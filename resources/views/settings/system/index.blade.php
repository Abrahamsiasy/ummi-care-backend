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
            <div class="mb-3" data-branding-themes>
                <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-1">
                    <label class="form-label mb-0">{{ __('settings.recommended_themes') }}</label>
                    <span class="small text-secondary" data-branding-theme-status data-custom-label="{{ __('settings.theme_custom') }}">
                        {{ $activeTheme ? collect($themes)->firstWhere('key', $activeTheme)['name'] : __('settings.theme_custom') }}
                    </span>
                </div>
                <p class="form-text mt-0">{{ __('settings.recommended_themes_help') }}</p>
                <div class="uc-theme-grid">
                    @foreach ($themes as $theme)
                        <button
                            type="button"
                            class="uc-theme-card {{ $activeTheme === $theme['key'] ? 'is-selected' : '' }}"
                            data-brand-theme="{{ $theme['key'] }}"
                            data-theme-name="{{ $theme['name'] }}"
                            data-primary="{{ $theme['primary'] }}"
                            data-sidebar="{{ $theme['sidebar'] }}"
                            data-sidebar-text="{{ $theme['palette']['text'] }}"
                            data-sidebar-muted="{{ $theme['palette']['muted'] }}"
                            data-sidebar-hover="{{ $theme['palette']['hover'] }}"
                            data-sidebar-active="{{ $theme['palette']['active'] }}"
                            data-sidebar-border="{{ $theme['palette']['border'] }}"
                            aria-pressed="{{ $activeTheme === $theme['key'] ? 'true' : 'false' }}"
                        >
                            <span class="uc-theme-preview" aria-hidden="true">
                                <span class="uc-theme-preview-sidebar" style="background: {{ $theme['sidebar'] }}; color: {{ $theme['palette']['text'] }};">
                                    <span class="uc-theme-preview-brand"></span>
                                    <span class="uc-theme-preview-item"></span>
                                    <span class="uc-theme-preview-item is-active"></span>
                                </span>
                                <span class="uc-theme-preview-main">
                                    <span class="uc-theme-preview-button" style="background: {{ $theme['primary'] }};"></span>
                                    <span class="uc-theme-preview-line"></span>
                                    <span class="uc-theme-preview-line is-short"></span>
                                </span>
                            </span>
                            <span class="uc-theme-name">{{ $theme['name'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">{{ __('settings.custom_colours') }}</label>
                <p class="form-text mt-0">{{ __('settings.custom_colours_help') }}</p>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="primary_color">{{ __('settings.primary_colour') }}</label>
                        <input id="primary_color" class="form-control form-control-color" type="color" name="primary_color" value="{{ $branding['primary_color'] }}" data-branding-primary>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="sidebar_color">{{ __('settings.sidebar_colour') }}</label>
                        <input id="sidebar_color" class="form-control form-control-color" type="color" name="sidebar_color" value="{{ $branding['sidebar_color'] }}" data-branding-sidebar>
                    </div>
                </div>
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
            @continue(in_array($group, ['branding', 'website', 'mail', 'pricing'], true))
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
