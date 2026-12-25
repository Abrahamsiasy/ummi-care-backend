@extends('layouts.app')

@section('title', __('layout.dashboard'))

@section('content')
    <x-card :title="__('layout.dashboard')">
        <p class="mb-3">{{ __('settings.dashboard_intro') }}</p>
        <div class="d-flex flex-wrap gap-2">
            @can('areas.manage')
                <a class="btn btn-outline-primary" href="{{ route('settings.areas.index') }}"><i class="bi bi-geo-alt me-1"></i>{{ __('settings.areas') }}</a>
            @endcan
            @can('facilities.manage')
                <a class="btn btn-outline-primary" href="{{ route('settings.facilities.index') }}"><i class="bi bi-hospital me-1"></i>{{ __('settings.clinics') }}</a>
            @endcan
            @can('viewAny', \App\Models\Lookup::class)
                <a class="btn btn-primary" href="{{ route('settings.lookups.index') }}"><i class="bi bi-list-ul me-1"></i>{{ __('settings.lookups') }}</a>
            @endcan
            @can('viewAny', \App\Models\ScheduleTemplate::class)
                <a class="btn btn-outline-primary" href="{{ route('settings.schedules.index') }}"><i class="bi bi-calendar2-week me-1"></i>{{ __('settings.schedules') }}</a>
            @endcan
        </div>
    </x-card>
@endsection
