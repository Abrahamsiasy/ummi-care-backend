@extends('layouts.guest')

@section('title', __('auth.login'))
@section('heading', __('landing.staff_login'))
@section('lead', __('auth.sign_in'))

@section('content')
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-form.input name="email" type="text" :label="__('auth.email_or_phone')" :value="old('email')" required autofocus autocomplete="username" />
        <x-form.input name="password" type="password" :label="__('auth.password_label')" required autocomplete="current-password" />

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
                <label class="form-check-label" for="remember">{{ __('auth.remember') }}</label>
            </div>
            <a href="{{ route('password.request') }}">{{ __('auth.forgot_password') }}</a>
        </div>

        <div class="d-grid">
            <x-button>{{ __('auth.login') }}</x-button>
        </div>
    </form>
@endsection
