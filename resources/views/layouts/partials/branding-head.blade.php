@php
    $branding = $branding ?? \App\Services\Settings::branding();
    $primary = $branding['primary_color'] ?? '#0d6efd';
    $sidebar = $branding['sidebar_color'] ?? '#343a40';
    $rgb = sscanf($primary, '#%02x%02x%02x') ?: [13, 110, 253];
    $sidebarPalette = app(\App\Services\BrandingService::class)->sidebarPalette($sidebar);
@endphp
<style>
    :root {
        --uc-primary: {{ $primary }};
        --uc-primary-rgb: {{ implode(', ', $rgb) }};
        --uc-sidebar: {{ $sidebar }};
        --uc-sidebar-text: {{ $sidebarPalette['text'] }};
        --uc-sidebar-muted: {{ $sidebarPalette['muted'] }};
        --uc-sidebar-hover: {{ $sidebarPalette['hover'] }};
        --uc-sidebar-active: {{ $sidebarPalette['active'] }};
        --uc-sidebar-border: {{ $sidebarPalette['border'] }};
        --bs-primary: var(--uc-primary);
        --bs-primary-rgb: var(--uc-primary-rgb);
        --bs-link-color: var(--uc-primary);
        --bs-link-color-rgb: var(--uc-primary-rgb);
        --bs-link-hover-color-rgb: var(--uc-primary-rgb);
    }
</style>
@if (! empty($branding['favicon_path']))
    <link rel="icon" href="{{ asset('storage/'.$branding['favicon_path']) }}">
@endif
