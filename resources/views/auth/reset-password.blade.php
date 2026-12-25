@extends('layouts.guest')
@section('title', __('staff.password_changed'))
@section('content')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form.input name="email" type="email" :label="__('auth.email')" :value="$email" required />
        <x-form.input name="password" type="password" :label="__('auth.password_label')" required />
        <x-form.input name="password_confirmation" type="password" :label="__('staff.confirm_password')" required />
        <x-button>{{ __('settings.save') }}</x-button>
    </form>
@endsection
