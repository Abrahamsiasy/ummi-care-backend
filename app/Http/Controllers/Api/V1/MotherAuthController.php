<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MotherLoginRequest;
use App\Services\Api\MotherAccountService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class MotherAuthController extends Controller
{
    public function __construct(private MotherAccountService $accounts) {}

    public function login(MotherLoginRequest $request): JsonResponse
    {
        return ApiResponse::ok($this->accounts->login($request->validated()));
    }
}
