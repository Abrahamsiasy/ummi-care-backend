@extends('layouts.app')
@section('title', $mailboxMessage->subject)
@section('content')
    @php $folder = 'sent'; @endphp
    <div class="row g-3">
        @include('contact-messages._folders')
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ $mailboxMessage->subject }}</h3>
                    <a href="{{ route('contact-messages.index', ['folder' => 'sent']) }}" class="btn btn-outline-secondary btn-sm" title="{{ __('landing.admin_back') }}">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="card-body">
                    <p class="mb-1"><strong>{{ __('landing.admin_to') }}:</strong> {{ $mailboxMessage->to_name ? $mailboxMessage->to_name.' <'.$mailboxMessage->to_email.'>' : $mailboxMessage->to_email }}</p>
                    <p class="small text-secondary mb-3">
                        {{ ($mailboxMessage->sent_at ?? $mailboxMessage->created_at)?->timezone(config('app.display_timezone', 'Africa/Juba'))->format('Y-m-d H:i') }}
                        · {{ __('landing.admin_reply_'.$mailboxMessage->status.'_status') }}
                        @if ($mailboxMessage->error)
                            — {{ $mailboxMessage->error }}
                        @endif
                    </p>
                    <div class="mb-0" style="white-space: pre-wrap;">{{ $mailboxMessage->body }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
