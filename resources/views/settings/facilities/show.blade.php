@extends('layouts.app')
@section('title', $facility->name)
@section('content')
    <x-card :title="$facility->name">
        <p>Code: {{ $facility->code }}</p>
        <p>Type: {{ $facility->type?->name }}</p>
        <p>Area: {{ $facility->area?->name }}</p>
        <p>Partner: {{ $facility->partner?->name ?? '—' }}</p>
        @can('organisations.manage')
            <p>{{ __('settings.organisations') }}: {{ $facility->organisation?->name ?? '—' }}</p>
        @endcan
        <p>Services: {{ $facility->services->pluck('name')->join(', ') ?: '—' }}</p>
        <p>{{ __('settings.map_pin') }}:
            @if ($facility->latitude && $facility->longitude)
                {{ $facility->latitude }}, {{ $facility->longitude }}
                · <a href="https://www.openstreetmap.org/?mlat={{ $facility->latitude }}&mlon={{ $facility->longitude }}" target="_blank" rel="noopener">{{ $facility->latitude }}, {{ $facility->longitude }}</a>
            @else
                —
            @endif
        </p>
        <a href="{{ route('settings.facilities.edit', $facility) }}">{{ __('settings.edit') }}</a>
    </x-card>
@endsection
