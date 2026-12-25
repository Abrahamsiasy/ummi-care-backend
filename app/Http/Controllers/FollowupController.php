<?php

namespace App\Http\Controllers;

use App\Enums\FollowupStatus;
use App\Models\MissedVisitFollowup;
use App\Models\MissedVisitReason;
use App\Services\FollowupService;
use App\Support\Today;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FollowupController extends Controller
{
    public function __construct(private FollowupService $followups) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', MissedVisitFollowup::class);

        $rows = MissedVisitFollowup::query()
            ->visibleTo($request->user())
            ->where('status', FollowupStatus::Open)
            ->with(['mother.facility', 'baby', 'scheduleItem', 'attempts'])
            ->get()
            ->sortByDesc(fn (MissedVisitFollowup $row) => $row->mother?->is_high_risk)
            ->groupBy('mother_id');

        return view('followups.index', [
            'groups' => $rows,
            'reasons' => MissedVisitReason::query()->active()->orderBy('name')->get(),
            'today' => Today::date(),
        ]);
    }

    public function storeAttempt(Request $request, MissedVisitFollowup $followup): RedirectResponse
    {
        $this->authorize('record', $followup);
        $this->followups->recordAttempt($followup, $request->all(), $request->user());

        return back()->with('success', __('visits.attempt_saved'));
    }

    public function close(Request $request, MissedVisitFollowup $followup): RedirectResponse
    {
        $this->authorize('close', $followup);
        $this->followups->closeByHand($followup, $request->string('reason')->toString(), $request->user());

        return back()->with('success', __('visits.followup_closed'));
    }
}
