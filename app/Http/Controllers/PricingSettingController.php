<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePricingSettingsRequest;
use App\Models\Organisation;
use App\Services\PricingSettings;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PricingSettingController extends Controller
{
    public function edit(): View
    {
        $this->authorize('viewAny', Organisation::class);

        return view('settings.pricing.edit', [
            'pricing' => PricingSettings::all(),
        ]);
    }

    public function update(UpdatePricingSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Settings::set('pricing.currency', $data['currency'] ?? '');
        Settings::set('pricing.per_clinic_month', $this->price($data['per_clinic_month'] ?? null));
        Settings::set('pricing.per_mother_month', $this->price($data['per_mother_month'] ?? null));
        Settings::set('pricing.setup_fee', $this->price($data['setup_fee'] ?? null));
        Settings::set('pricing.sms_per_message', $this->price($data['sms_per_message'] ?? null));

        return back()->with('success', __('settings.saved'));
    }

    private function price(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return number_format((float) $value, 2, '.', '');
    }
}
