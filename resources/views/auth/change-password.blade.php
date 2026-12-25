@extends('layouts.app')
@section('title', __('staff.must_change_password'))
@section('content')
    <x-card :title="__('staff.must_change_password')">
        <form method="POST" action="{{ route('password.change.update') }}">
            @csrf
            <x-form.input name="password" type="password" :label="__('auth.password_label')" required />
            <x-form.input name="password_confirmation" type="password" :label="__('staff.confirm_password')" required />
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
