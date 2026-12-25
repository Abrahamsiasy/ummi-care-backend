<?php

namespace App\Http\Middleware;

use App\Services\Api\DeviceService;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceActive
{
    public function __construct(private DeviceService $devices) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $device = $this->devices->currentFromToken($user);
        if ($device?->isRevoked()) {
            $this->devices->revokeTokens($device);

            return ApiResponse::error(__('api.device_revoked'), 401, [], ['code' => 'device_revoked']);
        }

        if ($device) {
            $this->devices->touch($device, $request->header('X-App-Version'));
            $request->attributes->set('device', $device);
        }

        return $next($request);
    }
}
