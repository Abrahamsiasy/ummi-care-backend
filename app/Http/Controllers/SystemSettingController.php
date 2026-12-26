<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\BrandingService;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemSettingController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', SystemSetting::class);

        $branding = Settings::branding();
        $brandingService = app(BrandingService::class);

        return view('settings.system.index', [
            'groups' => SystemSetting::query()->orderBy('group')->orderBy('key')->get()->groupBy('group'),
            'branding' => $branding,
            'themes' => $brandingService->themes(),
            'activeTheme' => $brandingService->matchingThemeKey($branding['primary_color'] ?? null, $branding['sidebar_color'] ?? null),
            'contrastWarning' => $brandingService->contrastWarning(Settings::get('branding.primary_color')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('update', SystemSetting::class);

        foreach ($request->input('settings', []) as $key => $value) {
            $setting = SystemSetting::query()->where('key', $key)->first();
            if (! $setting || str_starts_with($key, 'branding.') || str_starts_with($key, 'website.') || str_starts_with($key, 'mail.') || str_starts_with($key, 'pricing.')) {
                continue;
            }
            Settings::set($key, $this->castInput($setting, $value));
        }

        return back()->with('success', __('settings.saved'));
    }

    public function updateBranding(Request $request, BrandingService $branding): RedirectResponse
    {
        $this->authorize('update', SystemSetting::class);

        $data = $request->validate([
            'app_name' => ['required', 'string', 'max:150'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sidebar_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => ['nullable', 'file', 'max:1024', 'mimes:png,jpg,jpeg,svg,ico'],
            'favicon' => ['nullable', 'file', 'max:1024', 'mimes:png,jpg,jpeg,svg,ico'],
        ]);

        Settings::set('branding.app_name', $data['app_name']);
        Settings::set('branding.primary_color', $data['primary_color']);
        Settings::set('branding.sidebar_color', $data['sidebar_color']);

        if ($request->hasFile('logo')) {
            $branding->storeUpload($request->file('logo'), 'logo');
        }
        if ($request->hasFile('favicon')) {
            $branding->storeUpload($request->file('favicon'), 'favicon');
        }

        $warning = $branding->contrastWarning($data['primary_color']);

        return back()->with('success', __('settings.saved'))->with('warning', $warning);
    }

    public function resetBranding(BrandingService $branding): RedirectResponse
    {
        $this->authorize('update', SystemSetting::class);
        $branding->reset();

        return back()->with('success', __('settings.branding_reset'));
    }

    private function castInput(SystemSetting $setting, mixed $value): mixed
    {
        return match ($setting->type->value) {
            'int' => $value === '' || $value === null ? null : (int) $value,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'list', 'json' => is_string($value) ? json_decode($value, true) : $value,
            default => $value === '' ? null : $value,
        };
    }
}
