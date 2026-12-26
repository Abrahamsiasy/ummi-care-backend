@extends('layouts.app')
@section('title', __('landing.admin_messages'))
@section('content')
    <x-card :title="$message->name">
        <p class="mb-1"><strong>{{ __('landing.admin_organisation') }}:</strong> {{ $message->organisation }}</p>
        <p class="mb-1"><strong>{{ __('landing.admin_email') }}:</strong> <a href="mailto:{{ $message->email }}">{{ $message->email }}</a></p>
        <p class="mb-3"><strong>{{ __('landing.admin_received') }}:</strong> {{ $message->created_at?->timezone(config('app.display_timezone', 'Africa/Juba'))->format('Y-m-d H:i') }}</p>
        <p class="mb-3">{{ $message->message }}</p>
        <a href="{{ route('contact-messages.index') }}">{{ __('landing.admin_back') }}</a>
    </x-card>
@endsection
