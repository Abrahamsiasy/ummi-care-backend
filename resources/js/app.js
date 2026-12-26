import './bootstrap';
import * as bootstrap from 'bootstrap';
import 'admin-lte';
import { OverlayScrollbars } from 'overlayscrollbars';
import { setupRichText } from './richtext';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    setupRichText();

    const sidebarWrapper = document.querySelector('.sidebar-wrapper');
    const isMobile = window.innerWidth <= 992;

    if (sidebarWrapper && ! isMobile) {
        OverlayScrollbars(sidebarWrapper, {
            scrollbars: {
                theme: 'os-theme-light',
                autoHide: 'leave',
                clickScroll: true,
            },
        });
    }

    setupBrandingThemes();
});

function setupBrandingThemes() {
    const root = document.querySelector('[data-branding-themes]');
    const primaryInput = document.querySelector('[data-branding-primary]');
    const sidebarInput = document.querySelector('[data-branding-sidebar]');
    const status = document.querySelector('[data-branding-theme-status]');

    if (! root || ! primaryInput || ! sidebarInput) {
        return;
    }

    const cards = [...root.querySelectorAll('[data-brand-theme]')];

    const applyPreview = (primary, sidebar, palette = null) => {
        const rgb = hexToRgb(primary);
        document.documentElement.style.setProperty('--uc-primary', primary);
        document.documentElement.style.setProperty('--bs-primary', primary);
        document.documentElement.style.setProperty('--bs-link-color', primary);
        if (rgb) {
            document.documentElement.style.setProperty('--uc-primary-rgb', rgb);
            document.documentElement.style.setProperty('--bs-primary-rgb', rgb);
            document.documentElement.style.setProperty('--bs-link-color-rgb', rgb);
            document.documentElement.style.setProperty('--bs-link-hover-color-rgb', rgb);
        }
        document.documentElement.style.setProperty('--uc-sidebar', sidebar);

        const colours = palette ?? sidebarPalette(sidebar);
        document.documentElement.style.setProperty('--uc-sidebar-text', colours.text);
        document.documentElement.style.setProperty('--uc-sidebar-muted', colours.muted);
        document.documentElement.style.setProperty('--uc-sidebar-hover', colours.hover);
        document.documentElement.style.setProperty('--uc-sidebar-active', colours.active);
        document.documentElement.style.setProperty('--uc-sidebar-border', colours.border);
    };

    const syncSelection = () => {
        const primary = primaryInput.value.toLowerCase();
        const sidebar = sidebarInput.value.toLowerCase();
        let matched = null;

        cards.forEach((card) => {
            const selected = card.dataset.primary.toLowerCase() === primary
                && card.dataset.sidebar.toLowerCase() === sidebar;
            card.classList.toggle('is-selected', selected);
            card.setAttribute('aria-pressed', selected ? 'true' : 'false');
            if (selected) {
                matched = card;
            }
        });

        if (status) {
            status.textContent = matched ? matched.dataset.themeName : (status.dataset.customLabel || 'Custom');
        }
    };

    cards.forEach((card) => {
        card.addEventListener('click', () => {
            primaryInput.value = card.dataset.primary;
            sidebarInput.value = card.dataset.sidebar;
            applyPreview(card.dataset.primary, card.dataset.sidebar, {
                text: card.dataset.sidebarText,
                muted: card.dataset.sidebarMuted,
                hover: card.dataset.sidebarHover,
                active: card.dataset.sidebarActive,
                border: card.dataset.sidebarBorder,
            });
            syncSelection();
        });
    });

    primaryInput.addEventListener('input', () => {
        applyPreview(primaryInput.value, sidebarInput.value);
        syncSelection();
    });
    sidebarInput.addEventListener('input', () => {
        applyPreview(primaryInput.value, sidebarInput.value);
        syncSelection();
    });
}

function hexToRgb(hex) {
    const match = /^#([0-9a-f]{6})$/i.exec(hex);
    if (! match) {
        return null;
    }
    const value = Number.parseInt(match[1], 16);
    return `${(value >> 16) & 255}, ${(value >> 8) & 255}, ${value & 255}`;
}

function sidebarPalette(hex) {
    const lightText = contrastRatio(hex, '#ffffff') >= contrastRatio(hex, '#1b1f24');

    return {
        text: lightText ? '#ffffff' : '#1b1f24',
        muted: lightText ? 'rgba(255, 255, 255, 0.88)' : 'rgba(27, 31, 36, 0.82)',
        hover: lightText ? 'rgba(255, 255, 255, 0.14)' : 'rgba(27, 31, 36, 0.08)',
        active: lightText ? 'rgba(255, 255, 255, 0.22)' : 'rgba(27, 31, 36, 0.12)',
        border: lightText ? 'rgba(255, 255, 255, 0.16)' : 'rgba(27, 31, 36, 0.12)',
    };
}

function contrastRatio(hexA, hexB) {
    const lighter = Math.max(luminance(hexA), luminance(hexB));
    const darker = Math.min(luminance(hexA), luminance(hexB));

    return (lighter + 0.05) / (darker + 0.05);
}

function luminance(hex) {
    const rgb = hexToRgb(hex);
    if (! rgb) {
        return 0;
    }

    const channels = rgb.split(',').map((part) => {
        const value = Number.parseInt(part.trim(), 10) / 255;
        return value <= 0.03928 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
}
