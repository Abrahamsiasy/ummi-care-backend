<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BabyResource;
use App\Models\Baby;
use App\Services\Babies\BabyService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BabyController extends Controller
{
    public function __construct(private BabyService $babies) {}

    public function show(Request $request, string $uuid): JsonResponse
    {
        $baby = Baby::query()->where('uuid', $uuid)->first();
        if (! $baby || ! $request->user()->can('view', $baby)) {
            abort(404);
        }

        $this->babies->recordView($baby);
        $baby->load(['mother', 'conditions', 'medications']);

        return ApiResponse::ok((new BabyResource($baby))->resolve());
    }
}
