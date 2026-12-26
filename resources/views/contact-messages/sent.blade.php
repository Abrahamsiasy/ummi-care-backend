@extends('layouts.app')
@section('title', __('landing.admin_sent'))
@section('content')
    <div class="row g-3">
        @include('contact-messages._folders')
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('landing.admin_sent') }}</h3>
                    <div class="card-tools">
                        <form method="GET" action="{{ route('contact-messages.index') }}" class="input-group input-group-sm" style="width: 16rem;">
                            <input type="hidden" name="folder" value="sent">
                            <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('landing.admin_search') }}" aria-label="{{ __('landing.admin_search') }}">
                        </form>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="d-flex align-items-center px-3 py-2 border-bottom">
                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('contact-messages.index', array_filter(['folder' => 'sent', 'q' => $search])) }}" title="{{ __('landing.admin_refresh') }}">
                            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                        </a>
                        <span class="ms-auto text-secondary small">
                            @if ($items->total() > 0)
                                {{ $items->firstItem() }}–{{ $items->lastItem() }} {{ __('landing.admin_of') }} {{ $items->total() }}
                            @elseif ($search !== '')
                                {{ __('landing.admin_empty_search') }}
                            @else
                                {{ __('landing.admin_empty_sent') }}
                            @endif
                        </span>
                    </div>
                    @if ($items->isEmpty())
                        <p class="p-3 mb-0">
                            {{ $search !== '' ? __('landing.admin_empty_search') : __('landing.admin_empty_sent') }}
                        </p>
                    @else
                        <ul class="list-group list-group-flush mb-0">
                            @foreach ($items as $item)
                                <li class="list-group-item d-flex align-items-center gap-2">
                                    <a href="{{ $item['url'] }}" class="flex-grow-1 d-flex flex-column flex-md-row gap-md-3 text-decoration-none text-body" style="min-width: 0;">
                                        <span class="text-truncate" style="min-width: 9rem;">{{ $item['to'] }}</span>
                                        <span class="flex-grow-1 text-truncate" style="min-width: 0;">
                                            <span class="badge {{ $item['status'] === 'sent' ? 'text-bg-success' : ($item['status'] === 'failed' ? 'text-bg-danger' : 'text-bg-secondary') }} me-2">
                                                {{ __('landing.admin_reply_'.$item['status'].'_status') }}
                                            </span>
                                            {{ $item['subject'] }} · {{ $item['email'] }}
                                            <span class="fw-normal text-secondary"> — {{ \Illuminate\Support\Str::limit(app(\App\Services\HtmlContent::class)->plain($item['body']), 90) }}</span>
                                        </span>
                                        <span class="text-secondary small text-md-end" style="min-width: 8rem;">
                                            {{ $item['at']?->timezone(config('app.display_timezone', 'Africa/Juba'))->format('Y-m-d H:i') }}
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                @if ($items->hasPages())
                    <div class="card-footer">{{ $items->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
