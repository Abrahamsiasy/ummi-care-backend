<?php

namespace App\Http\Middleware;

use App\Services\Api\ApiAuthService;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffAppAccess
{
    public function __construct(private ApiAuthService $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $this->auth->canUseApp($user) || ! $user->isActive()) {
            return ApiResponse::error(__('api.app_role_refused'), 403);
        }

        Auth::shouldUse('sanctum');
        Auth::setUser($user);

        return $next($request);
    }
}
