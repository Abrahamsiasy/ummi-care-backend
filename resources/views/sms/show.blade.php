@extends('layouts.app')
@section('title', __('sms.detail'))
@section('content')
    <x-card :title="__('sms.detail')">
        <p>{{ __('sms.mother_number') }}: {{ $message->mother?->mother_number ?? '—' }}</p>
        <p>{{ __('sms.type') }}: {{ $message->message_type->value }}</p>
        <p>{{ __('sms.language') }}: {{ $message->language_code }}</p>
        <p>{{ __('sms.status') }}: {{ $message->status->value }}</p>
        @if ($message->skip_reason)
            <p>{{ __('sms.skip_reason') }}: {{ $message->skip_reason }}</p>
        @endif
        <p>{{ __('sms.parts') }}: {{ $message->parts_count }}</p>
        <p>{{ __('sms.cost') }}: {{ $message->cost ?? '—' }} {{ $message->currency }}</p>
        <p>{{ __('sms.scheduled_for') }}: {{ $message->scheduled_for?->timezone(config('app.display_timezone', 'Africa/Juba')) }}</p>
        <p>{{ __('sms.sent_at') }}: {{ $message->sent_at?->timezone(config('app.display_timezone', 'Africa/Juba')) ?? '—' }}</p>
        <p>{{ __('sms.delivered_at') }}: {{ $message->delivered_at?->timezone(config('app.display_timezone', 'Africa/Juba')) ?? '—' }}</p>
        <p>{{ __('sms.attempts') }}: {{ $message->attempts }}</p>
        @if ($message->last_error)
            <p>{{ __('sms.last_error') }}: {{ $message->last_error }}</p>
        @endif
        <p>{{ __('sms.body') }}:</p>
        <p>{{ $message->body }}</p>
        <a class="btn btn-outline-secondary" href="{{ route('sms.index') }}">{{ __('sms.log') }}</a>
    </x-card>
@endsection
