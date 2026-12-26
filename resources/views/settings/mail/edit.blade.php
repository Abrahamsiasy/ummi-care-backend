@extends('layouts.app')
@section('title', __('settings.mail'))
@section('content')
    <x-card :title="__('settings.mail')">
        <p class="text-body-secondary">{{ __('settings.mail_help') }}</p>
        @if ($mail['can_send'])
            <div class="alert alert-success">{{ __('settings.mail_ready') }}</div>
        @else
            <div class="alert alert-warning">{{ __('settings.mail_not_ready') }}</div>
        @endif
        <form method="POST" action="{{ route('settings.mail.update') }}">
            @csrf
            @method('PUT')
            <x-form.select name="mailer" :label="__('settings.mail_mailer')" :options="[
                'env' => __('settings.mail_mailer_env'),
                'log' => __('settings.mail_mailer_log'),
                'smtp' => __('settings.mail_mailer_smtp'),
            ]" :value="$mail['mailer']" />
            <div class="row g-3">
                <div class="col-md-8">
                    <x-form.input name="host" :label="__('settings.mail_host')" :value="$mail['host']" />
                </div>
                <div class="col-md-4">
                    <x-form.input name="port" type="number" :label="__('settings.mail_port')" :value="$mail['port']" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="username" :label="__('settings.mail_username')" :value="$mail['username']" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="password" type="password" :label="__('settings.mail_password')" />
                    <div class="form-text">{{ $mail['password_set'] ? __('settings.mail_password_set') : __('settings.mail_password_empty') }}</div>
                </div>
            </div>
            <x-form.select name="encryption" :label="__('settings.mail_encryption')" :options="[
                'none' => __('settings.mail_encryption_none'),
                'tls' => __('settings.mail_encryption_tls'),
                'ssl' => __('settings.mail_encryption_ssl'),
            ]" :value="$mail['encryption']" />
            <div class="row g-3">
                <div class="col-md-6">
                    <x-form.input name="from_address" type="email" :label="__('settings.mail_from_address')" :value="$mail['from_address']" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="from_name" :label="__('settings.mail_from_name')" :value="$mail['from_name']" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="notify_email" type="email" :label="__('settings.mail_notify_email')" :value="$mail['notify_email']" />
                    <div class="form-text">{{ __('settings.mail_notify_help') }}</div>
                </div>
            </div>
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
