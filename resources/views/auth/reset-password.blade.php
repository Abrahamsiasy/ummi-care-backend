@extends('layouts.guest')

@section('title', __('auth.reset_password'))
@section('heading', __('auth.reset_password'))
@section('lead', __('auth.reset_password_lead'))

@section('content')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form.input name="email" type="email" :label="__('auth.email')" :value="$email" required />
        <x-form.input name="password" type="password" :label="__('auth.password_label')" required />
        <x-form.input name="password_confirmation" type="password" :label="__('staff.confirm_password')" required />
        <div class="d-grid mb-3">
            <x-button>{{ __('settings.save') }}</x-button>
        </div>
        <p class="mb-0"><a href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a></p>
    </form>
@endsection
