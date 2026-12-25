<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FollowupStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\FollowupResource;
use App\Models\MissedVisitFollowup;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FollowupController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MissedVisitFollowup::class);

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $page = MissedVisitFollowup::query()
            ->visibleTo($request->user())
            ->where('status', FollowupStatus::Open)
            ->orderByDesc('id')
            ->paginate($perPage);

        return ApiResponse::ok(
            FollowupResource::collection($page->items())->resolve(),
            [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        );
    }
}
