<ol class="breadcrumb float-sm-end mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('layout.home') }}</a></li>
    @hasSection('breadcrumb')
        @yield('breadcrumb')
    @else
        <li class="breadcrumb-item active" aria-current="page">@yield('title', __('layout.dashboard'))</li>
    @endif
</ol>
