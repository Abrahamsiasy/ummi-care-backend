<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ReferralResource;
use App\Models\Referral;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Referral::class);

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $query = Referral::query()->visibleTo($request->user());
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $page = $query->orderByDesc('id')->paginate($perPage);

        return ApiResponse::ok(
            ReferralResource::collection($page->items())->resolve(),
            [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        );
    }
}
