<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('layout.dashboard')) · {{ $branding['app_name'] ?? config('app.name') }}</title>
    <script>
        (() => {
            const root = document.documentElement;
            if (root.getAttribute('data-lte-color-mode') === 'off') {
                return;
            }
            let stored = null;
            try {
                stored = localStorage.getItem('lte-theme');
            } catch (e) {}
            const authored = root.getAttribute('data-bs-theme');
            let resolved = 'light';
            if (stored === 'dark' || stored === 'light') {
                resolved = stored;
            } else if (authored === 'dark' || authored === 'light') {
                resolved = authored;
            } else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                resolved = 'dark';
            }
            root.setAttribute('data-bs-theme', resolved);
            root.style.colorScheme = resolved;
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials.branding-head')
</head>
<body class="layout-fixed sidebar-expand-lg uc-admin">
    <div class="app-wrapper">
        @include('layouts.partials.topbar')
        @include('layouts.partials.sidebar')

        <main class="app-main">
            <div class="app-content-header">
                <div class="container-fluid">
                    <div class="row align-items-center">
                        <div class="col-sm-6">
                            <h3 class="mb-0">@yield('title', __('layout.dashboard'))</h3>
                            @hasSection('subtitle')
                                <p class="uc-page-subtitle mb-0">@yield('subtitle')</p>
                            @endif
                        </div>
                        <div class="col-sm-6">
                            @include('layouts.partials.breadcrumbs')
                        </div>
                    </div>
                </div>
            </div>
            <div class="app-content">
                <div class="container-fluid">
                    @include('layouts.partials.flash')
                    @if (! empty($clinicalDraftBanner))
                        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <strong>{{ __('settings.clinical_banner') }}</strong>
                                <div>{{ __('settings.clinical_banner_help') }}</div>
                            </div>
                            @can('viewAny', \App\Models\Lookup::class)
                                <a class="btn btn-sm btn-warning" href="{{ route('settings.lookups.index') }}">{{ __('settings.review_clinical_lists') }}</a>
                            @endcan
                        </div>
                    @endif
                    @if (session('warning'))
                        <div class="alert alert-warning">{{ session('warning') }}</div>
                    @endif
                    @yield('content')
                </div>
            </div>
        </main>

        <footer class="app-footer">
            <strong>{{ __('layout.footer') }}</strong>
        </footer>
    </div>
</body>
</html>
