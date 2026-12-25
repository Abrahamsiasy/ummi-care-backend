@extends('layouts.app')
@section('title', __('mothers.transfer'))
@section('content')
    <x-card :title="__('mothers.transfer')">
        <form method="POST" action="{{ route('mothers.transfer.store', $mother) }}">
            @csrf
            <x-form.select name="to_facility_id" :label="__('mothers.to_clinic')" :options="$facilities->pluck('name', 'id')" :placeholder="__('mothers.none')" />
            <x-form.select name="to_midwife_id" :label="__('mothers.to_midwife')" :options="$midwives->mapWithKeys(fn ($m) => [$m->id => $m->displayName()])" :placeholder="__('mothers.none')" />
            <x-form.input name="to_outside_name" :label="__('mothers.outside_name')" />
            <x-form.input name="reason" :label="__('mothers.reason')" required />
            <x-button>{{ __('mothers.transfer') }}</x-button>
        </form>
    </x-card>
@endsection
