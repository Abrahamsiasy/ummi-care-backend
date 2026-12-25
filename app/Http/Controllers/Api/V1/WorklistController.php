<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ScheduleItemResource;
use App\Models\ScheduleItem;
use App\Services\ScheduleQueries;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorklistController extends Controller
{
    public function __construct(private ScheduleQueries $queries) {}

    public function due(Request $request): JsonResponse
    {
        $this->authorize('viewAny', ScheduleItem::class);
        $items = $this->queries->dueToday($request->user());

        return ApiResponse::ok(ScheduleItemResource::collection($items)->resolve());
    }

    public function missed(Request $request): JsonResponse
    {
        $this->authorize('viewAny', ScheduleItem::class);
        $items = $this->queries->missed($request->user());

        return ApiResponse::ok(ScheduleItemResource::collection($items)->resolve());
    }
}
