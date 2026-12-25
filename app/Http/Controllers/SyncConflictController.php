<?php

namespace App\Http\Controllers;

use App\Enums\SyncConflictStatus;
use App\Models\SyncConflict;
use App\Services\Api\SyncConflictService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SyncConflictController extends Controller
{
    public function __construct(private SyncConflictService $conflicts) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', SyncConflict::class);

        $rows = SyncConflict::query()
            ->visibleTo($request->user())
            ->where('status', SyncConflictStatus::Open)
            ->with(['user', 'device'])
            ->latest('id')
            ->paginate(20);

        return view('sync-conflicts.index', ['conflicts' => $rows]);
    }

    public function keepServer(Request $request, SyncConflict $syncConflict): RedirectResponse
    {
        $this->authorize('resolve', $syncConflict);
        $this->conflicts->keepServer($syncConflict, $request->user());

        return back()->with('success', __('api.conflict_kept'));
    }

    public function applyClient(Request $request, SyncConflict $syncConflict): RedirectResponse
    {
        $this->authorize('resolve', $syncConflict);
        $this->conflicts->applyClient($syncConflict, $request->user());

        return back()->with('success', __('api.conflict_applied'));
    }
}
