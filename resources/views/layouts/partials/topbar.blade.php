<nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="{{ __('layout.toggle_sidebar') }}">
                    <i class="bi bi-list"></i>
                </a>
            </li>
            <li class="nav-item d-none d-md-flex align-items-center">
                <span class="nav-link fw-semibold">{{ $branding['app_name'] ?? config('app.name') }}</span>
            </li>
        </ul>
        <ul class="navbar-nav ms-auto align-items-center gap-2">
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="d-none d-sm-inline">{{ __('layout.language') }}: </span>{{ __('layout.language_placeholder') }}
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item-text">{{ __('layout.language_placeholder') }}</span></li>
                </ul>
            </li>
            <li class="nav-item">
                <span class="uc-user-chip" title="{{ auth()->user()->name }}">
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
                </span>
            </li>
            <li class="nav-item">
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary btn-sm text-nowrap">{{ __('auth.logout') }}</button>
                </form>
            </li>
        </ul>
    </div>
</nav>
