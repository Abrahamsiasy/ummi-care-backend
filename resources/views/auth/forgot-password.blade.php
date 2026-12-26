@extends('layouts.guest')

@section('title', __('auth.forgot_password'))
@section('heading', __('auth.forgot_password'))
@section('lead', __('auth.forgot_password_lead'))

@section('content')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-form.input name="email" type="email" :label="__('auth.email')" required autofocus />
        <div class="d-grid mb-3">
            <x-button>{{ __('auth.send_reset_link') }}</x-button>
        </div>
        <p class="mb-0"><a href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a></p>
    </form>
@endsection
