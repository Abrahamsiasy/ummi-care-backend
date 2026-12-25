<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SyncPushRequest;
use App\Models\Mother;
use App\Services\Api\SyncPullService;
use App\Services\Api\SyncPushService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function __construct(
        private SyncPullService $pull,
        private SyncPushService $push,
    ) {}

    public function pull(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Mother::class);

        $result = $this->pull->pull(
            $request->user(),
            $request->query('cursor'),
            (int) $request->query('limit', 500),
            $request->attributes->get('device'),
        );

        return response()->json($result);
    }

    public function push(SyncPushRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Mother::class);

        $results = $this->push->push(
            $request->user(),
            $request->validated(),
            $request->attributes->get('device'),
        );

        return ApiResponse::ok($results);
    }
}
