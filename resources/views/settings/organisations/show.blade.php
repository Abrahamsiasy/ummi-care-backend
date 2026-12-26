@extends('layouts.app')
@section('title', $organisation->name)
@section('content')
    <x-card :title="$organisation->name">
        <p>{{ __('settings.type') }}: {{ __('settings.organisation_type_'.$organisation->type->value) }}</p>
        <p>{{ __('settings.status') }}: {{ __('settings.organisation_status_'.$organisation->status->value) }}</p>
        <p>{{ __('settings.billing_plan') }}: {{ __('settings.billing_plan_'.$organisation->billing_plan->value) }}</p>
        <p>{{ __('settings.contact_person') }}: {{ $organisation->contact_person ?: '—' }}</p>
        <p>{{ __('settings.organisation_email') }}: {{ $organisation->email ?: '—' }}</p>
        <p>{{ __('settings.organisation_phone') }}: {{ $organisation->phone ?: '—' }}</p>
        <p>{{ __('settings.contract_start') }}: {{ $organisation->contract_start?->format('Y-m-d') ?: '—' }}</p>
        <p>{{ __('settings.contract_end') }}: {{ $organisation->contract_end?->format('Y-m-d') ?: '—' }}</p>
        <p>{{ __('settings.notes') }}: {{ $organisation->notes ?: '—' }}</p>
        <h2 class="h5 mt-4">{{ __('settings.clinics') }}</h2>
        @if ($organisation->facilities->isEmpty())
            <p class="text-body-secondary">{{ __('settings.organisation_no_clinics') }}</p>
        @else
            <ul>
                @foreach ($organisation->facilities as $facility)
                    <li><a href="{{ route('settings.facilities.show', $facility) }}">{{ $facility->name }}</a> ({{ $facility->status->value }})</li>
                @endforeach
            </ul>
        @endif
        <div class="d-flex gap-2 mt-3">
            <a class="btn btn-primary" href="{{ route('settings.organisations.edit', $organisation) }}">{{ __('settings.edit') }}</a>
            <a class="btn btn-outline-secondary" href="{{ route('settings.usage.index', ['organisation_id' => $organisation->id, 'month' => now(config('app.display_timezone', 'Africa/Juba'))->format('Y-m')]) }}">{{ __('settings.usage_report') }}</a>
            <form method="POST" action="{{ route('settings.organisations.destroy', $organisation) }}" onsubmit="return confirm(@json(__('layout.confirm_delete')))">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger" type="submit">{{ __('layout.delete') }}</button>
            </form>
        </div>
    </x-card>
@endsection
