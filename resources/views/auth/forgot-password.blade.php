@extends('layouts.guest')
@section('title', __('auth.forgot_password'))
@section('content')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-form.input name="email" type="email" :label="__('auth.email')" required />
        <x-button>{{ __('auth.forgot_password') }}</x-button>
    </form>
@endsection
