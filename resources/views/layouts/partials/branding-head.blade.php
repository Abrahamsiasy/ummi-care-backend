@php
    $branding = $branding ?? \App\Services\Settings::branding();
    $primary = $branding['primary_color'] ?? '#0d6efd';
    $sidebar = $branding['sidebar_color'] ?? '#343a40';
    $rgb = sscanf($primary, '#%02x%02x%02x') ?: [13, 110, 253];
@endphp
<style>
    :root {
        --uc-primary: {{ $primary }};
        --uc-primary-rgb: {{ implode(', ', $rgb) }};
        --uc-sidebar: {{ $sidebar }};
        --bs-primary: var(--uc-primary);
        --bs-primary-rgb: var(--uc-primary-rgb);
    }
</style>
@if (! empty($branding['favicon_path']))
    <link rel="icon" href="{{ asset('storage/'.$branding['favicon_path']) }}">
@endif
