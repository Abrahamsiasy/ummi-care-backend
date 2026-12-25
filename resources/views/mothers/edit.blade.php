@extends('layouts.app')
@section('title', __('mothers.profile'))
@section('content')
    <x-card :title="__('mothers.profile')">
        <form method="POST" action="{{ route('mothers.update', $mother) }}">
            @csrf
            @method('PUT')
            <x-form.input name="first_name" :label="__('mothers.first_name')" :value="$mother->first_name" />
            <x-form.input name="last_name" :label="__('mothers.last_name')" :value="$mother->last_name" />
            <x-form.input name="phone" :label="__('mothers.phone')" :value="$mother->phone" />
            <x-form.select name="phone_owner" :label="__('mothers.phone_owner')" :options="['own' => 'own', 'partner' => 'partner', 'relative' => 'relative', 'neighbour' => 'neighbour', 'other' => 'other']" :value="$mother->phone_owner?->value" :placeholder="__('mothers.none')" />
            <x-form.select name="preferred_language_code" :label="__('mothers.language')" :options="$languages->pluck('name', 'code')" :value="$mother->preferred_language_code" />
            <x-form.select name="area_id" :label="__('mothers.area')" :options="$areas->pluck('name', 'id')" :value="$mother->area_id" />
            <x-form.input name="village" :label="__('mothers.village')" :value="$mother->village" />
            <x-button>{{ __('mothers.saved') }}</x-button>
        </form>
    </x-card>
@endsection
