<?php

namespace App\Http\Middleware;

use App\Services\Settings;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiAppVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $version = (string) $request->header('X-App-Version', '');
        $minimum = (string) Settings::get('api.min_app_version', '1.0.0');

        if ($version === '' || version_compare($version, $minimum, '<')) {
            return ApiResponse::error(__('api.update_required'), 426);
        }

        return $next($request);
    }
}
