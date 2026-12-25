<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BabyController;
use App\Http\Controllers\Api\V1\FollowupController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MotherAppController;
use App\Http\Controllers\Api\V1\MotherAuthController;
use App\Http\Controllers\Api\V1\MotherController;
use App\Http\Controllers\Api\V1\ReferralController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Controllers\Api\V1\WorklistController;
use App\Http\Middleware\EnsureApiAppVersion;
use App\Http\Middleware\EnsureDeviceActive;
use App\Http\Middleware\EnsureMotherAppEnabled;
use App\Http\Middleware\EnsureStaffAppAccess;
use App\Http\Middleware\ForceJson;
use Illuminate\Support\Facades\Route;

Route::middleware([ForceJson::class, EnsureApiAppVersion::class])->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:api-login');
    Route::post('/mother/auth/login', [MotherAuthController::class, 'login'])
        ->middleware([EnsureMotherAppEnabled::class, 'throttle:api-login']);

    Route::middleware(['auth:sanctum', EnsureStaffAppAccess::class, EnsureDeviceActive::class, 'throttle:api'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/me', [MeController::class, 'show']);
        Route::post('/me/password', [MeController::class, 'password']);

        Route::get('/sync/pull', [SyncController::class, 'pull']);
        Route::post('/sync/push', [SyncController::class, 'push']);

        Route::get('/mothers', [MotherController::class, 'index']);
        Route::get('/mothers/{uuid}', [MotherController::class, 'show']);
        Route::get('/babies/{uuid}', [BabyController::class, 'show']);
        Route::get('/worklist/due', [WorklistController::class, 'due']);
        Route::get('/worklist/missed', [WorklistController::class, 'missed']);
        Route::get('/followups', [FollowupController::class, 'index']);
        Route::get('/referrals', [ReferralController::class, 'index']);
    });

    Route::middleware(['auth:mother', EnsureMotherAppEnabled::class, 'throttle:api'])->group(function (): void {
        Route::get('/mother/summary', [MotherAppController::class, 'summary']);
        Route::get('/mother/schedule', [MotherAppController::class, 'schedule']);
        Route::get('/mother/visits', [MotherAppController::class, 'visits']);
        Route::get('/mother/tips', [MotherAppController::class, 'tips']);
    });
});
