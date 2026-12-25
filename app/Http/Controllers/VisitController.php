<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\VisitType;
use App\Http\Requests\StoreVisitRequest;
use App\Models\Baby;
use App\Models\ComplicationType;
use App\Models\Facility;
use App\Models\IllnessType;
use App\Models\LabTestType;
use App\Models\MedicationCatalog;
use App\Models\Mother;
use App\Models\ReferralReason;
use App\Models\ScheduleItem;
use App\Models\User;
use App\Models\Vaccine;
use App\Models\Visit;
use App\Services\AuditLogger;
use App\Services\VisitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VisitController extends Controller
{
    public function __construct(private VisitService $visits) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Visit::class);

        $query = Visit::query()->visibleTo($request->user())->with(['mother', 'baby', 'scheduleItem', 'performedBy']);
        if ($request->boolean('duplicates')) {
            $query->where('is_possible_duplicate', true)->whereNull('duplicate_reviewed_at');
        }

        return view('visits.index', [
            'visits' => $query->latest('visit_date')->paginate(30)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        $mother = $request->filled('mother_id') ? Mother::query()->findOrFail($request->integer('mother_id')) : null;
        $baby = $request->filled('baby_id') ? Baby::query()->findOrFail($request->integer('baby_id')) : null;
        if ($baby) {
            $mother = $baby->mother;
        }
        if ($mother) {
            $this->authorize('create', [Visit::class, $mother]);
        } else {
            abort_unless($request->user()->can('visits.record'), 403);
        }

        $type = VisitType::tryFrom($request->string('visit_type', $baby ? 'baby_checkup' : 'anc')->toString()) ?? VisitType::Anc;
        $visitDate = $request->string('visit_date', now()->toDateString())->toString();

        return view('visits.create', $this->formData($request, $mother, $baby, $type, $visitDate));
    }

    public function store(StoreVisitRequest $request): RedirectResponse
    {
        $mother = Mother::query()->findOrFail($request->integer('mother_id'));
        $this->authorize('create', [Visit::class, $mother]);
        $visit = $this->visits->record($this->normalized($request->validated() + $request->all()), $request->user());

        return redirect()->route('visits.show', $visit)->with('success', __('visits.saved'));
    }

    public function createJoint(Request $request): View
    {
        $mother = Mother::query()->findOrFail($request->integer('mother_id'));
        $this->authorize('create', [Visit::class, $mother]);

        $mother->load(['babies', 'pregnancies.delivery']);
        $visitDate = now()->toDateString();
        $babySigns = [];
        foreach ($mother->babies as $baby) {
            if ($baby->status->value === 'alive') {
                $babySigns[$baby->id] = $this->visits->dangerSignsFor(VisitType::BabyCheckup, $mother, $baby, $visitDate);
            }
        }

        return view('visits.joint', [
            'mother' => $mother,
            'facilities' => Facility::query()->orderBy('name')->get(),
            'motherSigns' => $this->visits->dangerSignsFor(VisitType::PncMother, $mother, null, $visitDate),
            'babySigns' => $babySigns,
        ]);
    }

    public function storeJoint(StoreVisitRequest $request): RedirectResponse
    {
        $mother = Mother::query()->findOrFail($request->integer('mother_id'));
        $this->authorize('create', [Visit::class, $mother]);
        $visits = $this->visits->recordJointPostnatal($request->all(), $request->user());

        return redirect()->route('visits.show', $visits[0])->with('success', __('visits.saved'));
    }

    public function show(Request $request, Visit $visit): View
    {
        $this->authorize('view', $visit);
        app(AuditLogger::class)->write(AuditAction::Viewed, $visit);
        $visit->load([
            'mother', 'baby', 'pregnancy', 'scheduleItem', 'facility', 'performedBy', 'recorder',
            'ancDetail.fetalObservations', 'pncDetail', 'babyCheckupDetail',
            'dangerSigns.dangerSign', 'labResults.type', 'vaccinations.vaccine',
            'medications.catalog', 'growthMeasurements', 'complications.type', 'illnesses.type', 'referrals.reason',
        ]);

        return view('visits.show', [
            'visit' => $visit,
            'canSensitive' => $request->user()->can('viewSensitive', $visit),
            'locked' => $this->visits->isLocked($visit),
        ]);
    }

    public function edit(Request $request, Visit $visit): View
    {
        $this->authorize('update', $visit);
        $type = $visit->visit_type;
        $mother = $visit->mother;
        $baby = $visit->baby;

        return view('visits.edit', $this->formData($request, $mother, $baby, $type, $visit->visit_date->toDateString()) + [
            'visit' => $visit->load(['ancDetail.fetalObservations', 'pncDetail', 'babyCheckupDetail', 'dangerSigns', 'labResults']),
            'locked' => $this->visits->isLocked($visit),
        ]);
    }

    public function update(StoreVisitRequest $request, Visit $visit): RedirectResponse
    {
        $this->authorize('update', $visit);
        $this->visits->update($visit, $this->normalized($request->validated() + $request->all()), $request->user());

        return redirect()->route('visits.show', $visit)->with('success', __('visits.saved'));
    }

    public function destroy(Request $request, Visit $visit): RedirectResponse
    {
        $this->authorize('delete', $visit);
        $this->visits->delete($visit, $request->string('reason')->toString(), $request->user());

        return redirect()->route('visits.index')->with('success', __('visits.deleted'));
    }

    public function reviewDuplicate(Request $request, Visit $visit): RedirectResponse
    {
        $this->authorize('reviewDuplicate', $visit);
        $this->visits->markDuplicateReviewed($visit, $request->user());

        return back()->with('success', __('visits.duplicate_reviewed'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, ?Mother $mother, ?Baby $baby, VisitType $type, string $visitDate): array
    {
        $subject = $baby ?? $mother;
        $signs = $mother ? $this->visits->dangerSignsFor($type, $mother, $baby, $visitDate) : [];

        return [
            'mother' => $mother,
            'baby' => $baby,
            'type' => $type,
            'visitDate' => $visitDate,
            'mothers' => Mother::query()->visibleTo($request->user())->orderBy('last_name')->limit(200)->get(),
            'babies' => $mother ? $mother->babies()->where('status', 'alive')->get() : collect(),
            'scheduleItems' => $subject
                ? ScheduleItem::query()->where('subject_type', $baby ? 'baby' : 'mother')->where('subject_id', $subject->id)->open()->orderBy('due_date')->get()
                : collect(),
            'dangerSigns' => $signs,
            'labTypes' => LabTestType::query()->active()->orderBy('name')->get(),
            'vaccines' => Vaccine::query()->active()->orderBy('name')->get(),
            'medicationsCatalog' => MedicationCatalog::query()->active()->orderBy('name')->get(),
            'complicationTypes' => ComplicationType::query()->active()->orderBy('name')->get(),
            'illnessTypes' => IllnessType::query()->active()->orderBy('name')->get(),
            'referralReasons' => ReferralReason::query()->active()->orderBy('name')->get(),
            'facilities' => Facility::query()->orderByDesc('is_referral_facility')->orderBy('name')->get(),
            'staff' => User::query()->orderBy('name')->get(),
            'counsellingTopics' => VisitService::COUNSELLING_TOPICS,
            'fetusCount' => $mother?->activePregnancy?->fetuses_count ?? 1,
            'sickUsesAnc' => $mother ? $this->visits->sickMotherUsesAnc($mother, $visitDate) : true,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalized(array $data): array
    {
        if (isset($data['danger_signs']) && is_array($data['danger_signs'])) {
            $data['danger_signs'] = array_values($data['danger_signs']);
        }
        if (! empty($data['referral']['referral_reason_id']) || ! empty($data['referral']['to_facility_id']) || ! empty($data['referral']['to_other_text'])) {
            $data['referral'] = $data['referral'];
        } else {
            unset($data['referral']);
        }

        return $data;
    }
}
