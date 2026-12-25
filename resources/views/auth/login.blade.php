@extends('layouts.guest')

@section('title', __('auth.login'))

@section('content')
    <p class="login-box-msg">{{ __('auth.sign_in') }}</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-form.input name="email" type="text" :label="__('auth.email_or_phone')" :value="old('email')" required autofocus autocomplete="username" />
        <p class="mb-3"><a href="{{ route('password.request') }}">{{ __('auth.forgot_password') }}</a></p>
        <x-form.input name="password" type="password" :label="__('auth.password_label')" required autocomplete="current-password" />

        <div class="row align-items-center">
            <div class="col-7">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
                    <label class="form-check-label" for="remember">{{ __('auth.remember') }}</label>
                </div>
            </div>
            <div class="col-5 d-grid">
                <x-button>{{ __('auth.login') }}</x-button>
            </div>
        </div>
    </form>
@endsection
