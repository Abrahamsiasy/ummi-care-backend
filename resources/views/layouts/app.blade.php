<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('layout.dashboard')) · {{ config('app.name') }}</title>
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
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">
        @include('layouts.partials.topbar')
        @include('layouts.partials.sidebar')

        <main class="app-main">
            <div class="app-content-header">
                <div class="container-fluid">
                    <div class="row align-items-center">
                        <div class="col-sm-6">
                            <h3 class="mb-0">@yield('title', __('layout.dashboard'))</h3>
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
