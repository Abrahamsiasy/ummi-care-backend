@php
    $folder = $folder ?? 'inbox';
@endphp
<div class="col-lg-3">
    <a href="{{ route('contact-messages.create') }}" class="btn btn-primary w-100 mb-3">
        <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
        {{ __('landing.admin_compose') }}
    </a>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">{{ __('landing.admin_folders') }}</h3>
        </div>
        <div class="card-body p-0">
            <ul class="nav nav-pills flex-column mb-0">
                <li class="nav-item">
                    <a href="{{ route('contact-messages.index', ['folder' => 'inbox']) }}" class="nav-link rounded-0 d-flex justify-content-between {{ $folder === 'inbox' ? 'active' : '' }}">
                        <span><i class="bi bi-inbox me-2" aria-hidden="true"></i>{{ __('landing.admin_inbox') }}</span>
                        @if ($unreadCount > 0)
                            <span class="badge {{ $folder === 'inbox' ? 'text-bg-light' : 'text-bg-primary' }}">{{ $unreadCount }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('contact-messages.index', ['folder' => 'unread']) }}" class="nav-link rounded-0 d-flex justify-content-between {{ $folder === 'unread' ? 'active' : '' }}">
                        <span><i class="bi bi-envelope me-2" aria-hidden="true"></i>{{ __('landing.admin_unread') }}</span>
                        @if ($unreadCount > 0)
                            <span class="badge {{ $folder === 'unread' ? 'text-bg-light' : 'text-bg-primary' }}">{{ $unreadCount }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('contact-messages.index', ['folder' => 'sent']) }}" class="nav-link rounded-0 d-flex justify-content-between {{ $folder === 'sent' ? 'active' : '' }}">
                        <span><i class="bi bi-send me-2" aria-hidden="true"></i>{{ __('landing.admin_sent') }}</span>
                        @if ($sentCount > 0)
                            <span class="badge {{ $folder === 'sent' ? 'text-bg-light' : 'text-bg-secondary' }}">{{ $sentCount }}</span>
                        @endif
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>
