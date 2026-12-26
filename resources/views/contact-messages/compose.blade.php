@extends('layouts.app')
@section('title', __('landing.admin_compose'))
@section('content')
    @php $folder = 'inbox'; @endphp
    <div class="row g-3">
        @include('contact-messages._folders')
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('landing.admin_reply') }}</h3>
                </div>
                <form method="POST" action="{{ route('contact-messages.reply', $message) }}">
                    @csrf
                    <div class="card-body">
                        @if ($canSend)
                            <p class="text-secondary">{{ __('landing.admin_reply_help', ['email' => $message->email]) }}</p>
                        @else
                            <div class="alert alert-warning">{{ __('landing.admin_reply_unconfigured') }}</div>
                        @endif
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="mail-to">{{ __('landing.admin_to') }}</label>
                                <input type="email" class="form-control" id="mail-to" value="{{ $message->name }} <{{ $message->email }}>" readonly>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="mail-subject">{{ __('landing.admin_subject') }}</label>
                                <input type="text" class="form-control" id="mail-subject" value="{{ __('landing.mail_reply_subject') }}" readonly>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="body">{{ __('landing.admin_message') }}</label>
                                <textarea class="form-control @error('body') is-invalid @enderror" id="body" name="body" rows="12" required style="min-height: 16rem;">{{ old('body') }}</textarea>
                                @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex gap-2">
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-send me-1" aria-hidden="true"></i>{{ __('landing.admin_reply_send') }}
                        </button>
                        <a href="{{ route('contact-messages.show', $message) }}" class="btn btn-outline-danger ms-auto">
                            <i class="bi bi-x-lg me-1" aria-hidden="true"></i>{{ __('landing.admin_discard') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
