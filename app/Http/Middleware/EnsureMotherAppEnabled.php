<?php

namespace App\Http\Middleware;

use App\Services\Settings;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureMotherAppEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Settings::get('mother_app.enabled', false)) {
            return ApiResponse::error(__('api.mother_app_disabled'), 403);
        }

        if ($request->user()) {
            Auth::shouldUse('mother');
            Auth::setUser($request->user());
        }

        return $next($request);
    }
}
