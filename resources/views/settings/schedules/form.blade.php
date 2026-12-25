@extends('layouts.app')
@section('title', __('settings.schedules'))
@section('content')
    <x-card>
        <form method="POST" action="{{ route('settings.schedules.store') }}">
            @csrf
            <x-form.input name="name" label="Name" required />
            <x-form.select name="applies_to" label="Applies to" :options="collect(\App\Enums\ScheduleAppliesTo::cases())->mapWithKeys(fn ($c) => [$c->value => $c->value])" />
            <x-form.input name="source_reference" label="Source" />
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
