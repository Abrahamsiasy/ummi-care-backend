<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\Settings;
use App\Services\WebsiteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebsiteSettingController extends Controller
{
    public function edit(WebsiteService $website): View
    {
        $this->authorize('update', SystemSetting::class);

        return view('settings.website.edit', [
            'website' => $website->publicDetails(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('update', SystemSetting::class);

        $data = $request->validate([
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:150'],
            'country' => ['nullable', 'string', 'max:150'],
            'organisation' => ['nullable', 'string', 'max:150'],
            'terms' => ['nullable', 'string', 'max:20000'],
            'privacy' => ['nullable', 'string', 'max:20000'],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'show_members_on_home' => ['sometimes', 'boolean'],
            'show_members_in_nav' => ['sometimes', 'boolean'],
        ]);

        foreach (['organisation', 'contact_email', 'contact_phone', 'address', 'city', 'country', 'terms', 'privacy', 'seo_title', 'seo_description'] as $key) {
            Settings::set('website.'.$key, $data[$key] ?? '');
        }

        Settings::set('website.show_members_on_home', $request->boolean('show_members_on_home'));
        Settings::set('website.show_members_in_nav', $request->boolean('show_members_in_nav'));

        return back()->with('success', __('settings.saved'));
    }
}
