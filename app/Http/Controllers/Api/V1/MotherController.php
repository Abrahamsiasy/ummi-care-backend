<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\MotherResource;
use App\Models\Mother;
use App\Services\Mothers\MotherService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MotherController extends Controller
{
    public function __construct(private MotherService $mothers) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Mother::class);

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $query = Mother::query()->visibleTo($request->user())->with(['facility', 'conditions', 'medications']);

        if ($request->filled('search')) {
            $term = $request->string('search')->toString();
            $byPhone = $this->mothers->searchByPhone($term);
            $query->where(function ($q) use ($term, $byPhone): void {
                $q->where('first_name', 'like', '%'.$term.'%')
                    ->orWhere('last_name', 'like', '%'.$term.'%')
                    ->orWhere('mother_number', 'like', '%'.$term.'%');
                if ($byPhone) {
                    $q->orWhere('id', $byPhone->id);
                }
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->boolean('high_risk')) {
            $query->where('is_high_risk', true);
        }

        $page = $query->orderBy('last_name')->paginate($perPage);

        return ApiResponse::ok(
            MotherResource::collection($page->items())->resolve(),
            [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        );
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $mother = Mother::query()->where('uuid', $uuid)->first();
        if (! $mother || ! $request->user()->can('view', $mother)) {
            abort(404);
        }

        $this->mothers->recordView($mother);
        $mother->load(['facility', 'conditions', 'medications', 'allergies', 'babies']);

        return ApiResponse::ok((new MotherResource($mother))->resolve());
    }
}
