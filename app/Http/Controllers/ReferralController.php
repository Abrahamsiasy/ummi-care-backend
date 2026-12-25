<?php

namespace App\Http\Controllers;

use App\Enums\ReferralOutcome;
use App\Enums\ReferralStatus;
use App\Enums\ReferralUrgency;
use App\Models\Facility;
use App\Models\Referral;
use App\Services\ReferralService;
use App\Support\Today;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralController extends Controller
{
    public function __construct(private ReferralService $referrals) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Referral::class);

        $query = Referral::query()->visibleTo($request->user())->with(['mother.facility', 'baby', 'toFacility', 'reason']);
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('urgency')) {
            $query->where('urgency', $request->string('urgency'));
        }
        if ($request->boolean('overdue')) {
            $query->where('status', ReferralStatus::Referred)->whereDate('follow_up_due_date', '<', Today::date()->toDateString());
        }
        if ($request->filled('facility_id')) {
            $query->whereHas('mother', fn ($q) => $q->where('facility_id', $request->integer('facility_id')));
        }
        if ($request->filled('to_facility_id')) {
            $query->where('to_facility_id', $request->integer('to_facility_id'));
        }
        if ($request->filled('from')) {
            $query->whereDate('referred_at', '>=', $request->string('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('referred_at', '<=', $request->string('to'));
        }

        return view('referrals.index', [
            'referrals' => $query->latest('referred_at')->paginate(30)->withQueryString(),
            'facilities' => Facility::query()->orderBy('name')->get(),
            'statuses' => ReferralStatus::cases(),
            'urgencies' => ReferralUrgency::cases(),
        ]);
    }

    public function show(Referral $referral): View
    {
        $this->authorize('view', $referral);
        $referral->load(['mother', 'baby', 'visit', 'toFacility', 'fromFacility', 'reason', 'referredBy']);

        return view('referrals.show', [
            'referral' => $referral,
            'outcomes' => ReferralOutcome::cases(),
        ]);
    }

    public function update(Request $request, Referral $referral): RedirectResponse
    {
        $this->authorize('update', $referral);
        $this->referrals->updateStatus($referral, $request->all(), $request->user());

        return back()->with('success', __('visits.referral_updated'));
    }
}
