<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Services\Api\DeviceService;
use Illuminate\Http\RedirectResponse;

class DeviceController extends Controller
{
    public function __construct(private DeviceService $devices) {}

    public function revoke(Device $device): RedirectResponse
    {
        $this->authorize('revoke', $device);
        $this->devices->revoke($device);

        return back()->with('success', __('api.device_revoked_ok'));
    }
}
