<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BrandingService
{
    public const DEFAULT_PRIMARY = '#0d6efd';

    public const DEFAULT_SIDEBAR = '#343a40';

    public function storeUpload(UploadedFile $file, string $kind): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $contents = file_get_contents($file->getRealPath()) ?: '';

        if ($extension === 'svg') {
            $contents = $this->sanitizeSvg($contents);
        }

        $path = 'branding/'.$kind.'-'.uniqid().'.'.$extension;
        $old = Settings::get('branding.'.$kind.'_path');

        Storage::disk('public')->put($path, $contents);

        if (is_string($old) && $old !== '' && Storage::disk('public')->exists($old)) {
            Storage::disk('public')->delete($old);
        }

        Settings::set('branding.'.$kind.'_path', $path);

        return $path;
    }

    public function reset(): void
    {
        foreach (['logo_path', 'favicon_path'] as $key) {
            $old = Settings::get('branding.'.$key);
            if (is_string($old) && $old !== '') {
                Storage::disk('public')->delete($old);
            }
        }

        Settings::set('branding.app_name', 'Ummi Care');
        Settings::set('branding.logo_path', null);
        Settings::set('branding.favicon_path', null);
        Settings::set('branding.primary_color', self::DEFAULT_PRIMARY);
        Settings::set('branding.sidebar_color', self::DEFAULT_SIDEBAR);
    }

    public function contrastWarning(?string $hex): ?string
    {
        if (! $hex || ! preg_match('/^#[0-9A-Fa-f]{6}$/', $hex)) {
            return null;
        }

        $ratio = $this->contrastRatio($hex, '#ffffff');

        if ($ratio < 4.5) {
            return __('settings.contrast_warning');
        }

        return null;
    }

    public function sanitizeSvg(string $svg): string
    {
        $svg = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $svg) ?? $svg;
        $svg = preg_replace('/on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg) ?? $svg;
        $svg = preg_replace('/javascript:/i', '', $svg) ?? $svg;

        if (stripos($svg, '<svg') === false) {
            throw ValidationException::withMessages([
                'logo' => __('settings.invalid_svg'),
            ]);
        }

        return $svg;
    }

    private function contrastRatio(string $hexA, string $hexB): float
    {
        $l1 = $this->luminance($hexA);
        $l2 = $this->luminance($hexB);
        $lighter = max($l1, $l2);
        $darker = min($l1, $l2);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private function luminance(string $hex): float
    {
        $rgb = sscanf($hex, '#%02x%02x%02x');
        $channels = array_map(function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
