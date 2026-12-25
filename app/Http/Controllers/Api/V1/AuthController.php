<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Services\Api\ApiAuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private ApiAuthService $auth) {}

    public function login(LoginRequest $request): JsonResponse
    {
        return ApiResponse::ok($this->auth->login($request->validated()));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->user());

        return ApiResponse::ok(['logged_out' => true]);
    }
}
