<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('auth.login')) · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page bg-body-secondary">
    <main class="login-box">
        <h1 class="login-logo">{{ config('app.name') }}</h1>
        <div class="card">
            <div class="card-body login-card-body">
                @include('layouts.partials.flash')
                @yield('content')
            </div>
        </div>
    </main>
</body>
</html>
