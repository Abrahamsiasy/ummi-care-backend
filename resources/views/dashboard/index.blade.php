@extends('layouts.app')

@section('title', __('layout.dashboard'))

@section('content')
    <x-card :title="__('layout.dashboard')">
        <p class="mb-3">{{ __('settings.dashboard_intro') }}</p>
        <div class="d-flex flex-wrap gap-2">
            @can('areas.manage')
                <a class="btn btn-outline-primary" href="{{ route('settings.areas.index') }}">{{ __('settings.areas') }}</a>
            @endcan
            @can('facilities.manage')
                <a class="btn btn-outline-primary" href="{{ route('settings.facilities.index') }}">{{ __('settings.clinics') }}</a>
            @endcan
            @can('viewAny', \App\Models\Lookup::class)
                <a class="btn btn-primary" href="{{ route('settings.lookups.index') }}">{{ __('settings.lookups') }}</a>
            @endcan
            @can('viewAny', \App\Models\ScheduleTemplate::class)
                <a class="btn btn-outline-primary" href="{{ route('settings.schedules.index') }}">{{ __('settings.schedules') }}</a>
            @endcan
        </div>
    </x-card>
@endsection
