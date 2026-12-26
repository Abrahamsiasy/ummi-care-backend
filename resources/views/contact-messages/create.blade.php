@extends('layouts.app')
@section('title', __('landing.admin_compose'))
@section('content')
    @php $folder = 'compose'; @endphp
    <div class="row g-3">
        @include('contact-messages._folders')
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('landing.admin_compose') }}</h3>
                </div>
                <form method="POST" action="{{ route('contact-messages.send') }}">
                    @csrf
                    <div class="card-body">
                        @if ($canSend)
                            <p class="text-secondary">{{ __('landing.admin_compose_help') }}</p>
                        @else
                            <div class="alert alert-warning">{{ __('landing.admin_compose_unconfigured') }}</div>
                        @endif
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="to_email">{{ __('landing.admin_to') }}</label>
                                <input type="email" class="form-control @error('to_email') is-invalid @enderror" id="to_email" name="to_email" value="{{ old('to_email') }}" required>
                                @error('to_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="to_name">{{ __('landing.admin_to_name') }}</label>
                                <input type="text" class="form-control @error('to_name') is-invalid @enderror" id="to_name" name="to_name" value="{{ old('to_name') }}">
                                @error('to_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="subject">{{ __('landing.admin_subject') }}</label>
                                <input type="text" class="form-control @error('subject') is-invalid @enderror" id="subject" name="subject" value="{{ old('subject') }}" required>
                                @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
                            <i class="bi bi-send me-1" aria-hidden="true"></i>{{ __('landing.admin_compose_send') }}
                        </button>
                        <a href="{{ route('contact-messages.index') }}" class="btn btn-outline-danger ms-auto">
                            <i class="bi bi-x-lg me-1" aria-hidden="true"></i>{{ __('landing.admin_discard') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
