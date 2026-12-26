@extends('layouts.app')
@section('title', $message->name)
@section('content')
    @php
        $initials = collect(preg_split('/\s+/', trim($message->name)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        $folder = 'inbox';
    @endphp
    <div class="row g-3">
        @include('contact-messages._folders')
        <div class="col-lg-9">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ $message->organisation }}</h3>
                    <div class="btn-group btn-group-sm">
                        <a href="{{ route('contact-messages.index') }}" class="btn btn-outline-secondary" title="{{ __('landing.admin_back') }}">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        </a>
                        @if ($previous)
                            <a href="{{ route('contact-messages.show', $previous) }}" class="btn btn-outline-secondary" title="{{ __('landing.admin_previous') }}">
                                <i class="bi bi-chevron-up" aria-hidden="true"></i>
                            </a>
                        @endif
                        @if ($next)
                            <a href="{{ route('contact-messages.show', $next) }}" class="btn btn-outline-secondary" title="{{ __('landing.admin_next') }}">
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="d-flex gap-3 align-items-start mb-4">
                        <div class="flex-shrink-0 rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;" aria-hidden="true">
                            {{ $initials !== '' ? $initials : 'UC' }}
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between gap-2">
                                <div>
                                    <p class="mb-0 fw-semibold">{{ $message->name }}</p>
                                    <small class="text-secondary">{{ $message->email }} — {{ $message->organisation }}</small>
                                    @if ($message->organisation_type || $message->interested_in)
                                        <div class="small text-secondary">
                                            @if ($message->organisation_type)
                                                {{ __('landing.contact_organisation_type') }}: {{ __('landing.organisation_type_'.$message->organisation_type) }}
                                            @endif
                                            @if ($message->interested_in)
                                                · {{ __('landing.contact_interested_in') }}: {{ __('landing.interested_in_'.$message->interested_in) }}
                                            @endif
                                        </div>
                                    @endif
                                </div>
                                <small class="text-secondary">{{ $message->created_at?->timezone(config('app.display_timezone', 'Africa/Juba'))->format('Y-m-d H:i') }}</small>
                            </div>
                            <div class="mt-2">
                                <span class="badge {{ $message->notify_status === 'sent' ? 'text-bg-success' : ($message->notify_status === 'failed' ? 'text-bg-danger' : 'text-bg-secondary') }}">
                                    {{ __('landing.admin_notify_'.$message->notify_status) }}
                                </span>
                                @if ($message->notify_error)
                                    <small class="text-secondary">{{ $message->notify_error }}</small>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="mb-0" style="white-space: pre-wrap;">{{ $message->message }}</div>
                </div>
                <div class="card-footer d-flex gap-2">
                    <a href="{{ route('contact-messages.compose', $message) }}" class="btn btn-primary">
                        <i class="bi bi-reply me-1" aria-hidden="true"></i>{{ __('landing.admin_reply') }}
                    </a>
                    <a href="mailto:{{ $message->email }}" class="btn btn-outline-secondary">
                        <i class="bi bi-envelope me-1" aria-hidden="true"></i>{{ __('landing.admin_email') }}
                    </a>
                </div>
            </div>

            @foreach ($message->replies as $reply)
                <div class="card mb-3">
                    <div class="card-header">
                        <h3 class="card-title">{{ __('landing.admin_reply_from', ['name' => $reply->user?->name ?? __('landing.admin_staff')]) }}</h3>
                    </div>
                    <div class="card-body">
                        <p class="small text-secondary mb-2">
                            {{ $reply->created_at?->timezone(config('app.display_timezone', 'Africa/Juba'))->format('Y-m-d H:i') }}
                            · {{ __('landing.admin_reply_'.$reply->status.'_status') }}
                            @if ($reply->error)
                                — {{ $reply->error }}
                            @endif
                        </p>
                        <x-rich-html :body="$reply->body" />
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
