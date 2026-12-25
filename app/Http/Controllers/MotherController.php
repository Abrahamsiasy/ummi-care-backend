<?php

namespace App\Http\Controllers;

use App\Enums\ConsentType;
use App\Enums\MotherStatus;
use App\Enums\RoleName;
use App\Exceptions\DuplicateMotherFound;
use App\Http\Requests\StoreMotherRequest;
use App\Http\Requests\UpdateMotherRequest;
use App\Models\AllergyType;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\ComplicationType;
use App\Models\ConditionType;
use App\Models\ConsentText;
use App\Models\Facility;
use App\Models\Language;
use App\Models\MedicationCatalog;
use App\Models\Mother;
use App\Models\SmsInboundMessage;
use App\Models\SmsMessage;
use App\Models\User;
use App\Models\Vaccine;
use App\Models\Visit;
use App\Services\Access\ScopeResolver;
use App\Services\Mothers\ConsentService;
use App\Services\Mothers\DuplicateMotherFinder;
use App\Services\Mothers\LaterModuleHooks;
use App\Services\Mothers\MotherAnonymiser;
use App\Services\Mothers\MotherRegistrationService;
use App\Services\Mothers\MotherService;
use App\Services\Mothers\RiskAssessmentService;
use App\Services\ScheduleQueries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MotherController extends Controller
{
    public function __construct(
        private MotherRegistrationService $registration,
        private MotherService $mothers,
        private DuplicateMotherFinder $duplicates,
        private ConsentService $consents,
        private RiskAssessmentService $risk,
        private LaterModuleHooks $later,
        private ScopeResolver $scope,
        private MotherAnonymiser $anonymiser,
        private ScheduleQueries $schedules,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Mother::class);

        $query = Mother::query()
            ->visibleTo($request->user())
            ->with(['facility', 'primaryMidwife', 'activePregnancy', 'area']);

        if ($request->filled('q')) {
            $term = $request->string('q')->toString();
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
        if ($request->filled('facility_id')) {
            $query->where('facility_id', $request->integer('facility_id'));
        }
        if ($request->filled('area_id')) {
            $query->where('area_id', $request->integer('area_id'));
        }
        if ($request->filled('midwife_id')) {
            $query->whereHas('activeMidwifeAssignments', fn ($q) => $q->where('midwife_id', $request->integer('midwife_id')));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->boolean('high_risk')) {
            $query->where('is_high_risk', true);
        }
        if ($request->boolean('no_phone')) {
            $query->whereNull('phone_hash');
        }
        if ($request->filled('due_month')) {
            $query->whereHas('activePregnancy', fn ($q) => $q->whereMonth('edd_date', (int) substr($request->string('due_month')->toString(), 5, 2))
                ->whereYear('edd_date', (int) substr($request->string('due_month')->toString(), 0, 4)));
        }
        if ($request->filled('gestation_min')) {
            $query->whereHas('activePregnancy', fn ($q) => $q->where('gestation_weeks_at_registration', '>=', $request->integer('gestation_min')));
        }
        if ($request->filled('gestation_max')) {
            $query->whereHas('activePregnancy', fn ($q) => $q->where('gestation_weeks_at_registration', '<=', $request->integer('gestation_max')));
        }

        $title = $request->user()->hasRoleName(RoleName::Midwife) ? __('mothers.my_mothers') : __('mothers.mothers');

        return view('mothers.index', [
            'mothers' => $query->orderBy('last_name')->paginate(20)->withQueryString(),
            'title' => $title,
            'facilities' => Facility::query()->orderBy('name')->get(),
            'areas' => Area::query()->orderBy('name')->get(),
            'midwives' => User::role(RoleName::Midwife->value)->orderBy('name')->get(),
            'statuses' => MotherStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Mother::class);
        $language = $request->string('language', 'en')->toString();

        return view('mothers.create', $this->formData($request, $language));
    }

    public function store(StoreMotherRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Mother::class);
        $payload = $request->validated();
        $payload['confirm_not_duplicate'] = $request->boolean('confirm_not_duplicate');

        try {
            $mother = $this->registration->register($payload, $request->user());
        } catch (DuplicateMotherFound $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'candidates' => $e->candidates], 409);
            }

            return back()->withInput()->with('error', $e->getMessage())->with('duplicate_candidates', $e->candidates);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $mother->id, 'mother_number' => $mother->mother_number]], 201);
        }

        $pregnancy = $mother->pregnancies()->latest('id')->first();
        if ($pregnancy?->status->value === 'delivered' && ! $pregnancy->delivery) {
            return redirect()->route('deliveries.create', $mother)->with('success', __('mothers.registered'));
        }

        return redirect()->route('mothers.show', $mother)->with('success', __('mothers.registered'));
    }

    public function show(Request $request, Mother $mother): View
    {
        $this->authorize('view', $mother);
        $this->mothers->recordView($mother);

        $tab = $request->string('tab', 'summary')->toString();
        if ($tab === 'activity') {
            $this->authorize('audit.view');
        }

        $mother->load([
            'facility', 'area', 'primaryMidwife', 'account', 'consents', 'obstetricHistory',
            'pregnancies.riskFactors.factor', 'pregnancies.delivery.babies', 'activePregnancy.riskFactors.factor',
            'deliveries.babies', 'babies',
            'activeMidwifeAssignments.midwife', 'midwifeAssignments.midwife',
            'conditions.type', 'allergies.type', 'medications.catalog',
            'complications.type', 'vaccinations.vaccine', 'transfers',
        ]);

        $canSensitive = $request->user()->can('viewSensitive', $mother);
        $restrictedConditions = $mother->conditions->where('is_restricted', true)->count();
        $restrictedMeds = $mother->medications->where('is_restricted', true)->count();

        return view('mothers.show', [
            'mother' => $mother,
            'tab' => $tab,
            'canSensitive' => $canSensitive,
            'restrictedConditions' => $restrictedConditions,
            'restrictedMeds' => $restrictedMeds,
            'switchedOff' => $this->risk->switchedOffRules(),
            'preview' => $mother->activePregnancy ? $this->later->previewSchedule($mother->activePregnancy) : [],
            'scheduleItems' => $tab === 'schedule' ? $this->schedules->forSubject($mother) : collect(),
            'visits' => $tab === 'visits' ? Visit::query()->where('mother_id', $mother->id)->where('subject_type', 'mother')->with(['scheduleItem', 'performedBy'])->latest('visit_date')->get() : collect(),
            'smsMessages' => $tab === 'messages' ? SmsMessage::query()->where('mother_id', $mother->id)->latest('id')->get() : collect(),
            'inboundMessages' => $tab === 'messages' ? SmsInboundMessage::query()->where('mother_id', $mother->id)->latest('id')->get() : collect(),
            'schedulePending' => $mother->pregnancies->contains(fn ($pregnancy) => $pregnancy->schedule_status?->value === 'pending'),
            'conditionTypes' => ConditionType::query()->where('is_active', true)->orderBy('name')->get(),
            'allergyTypes' => AllergyType::query()->where('is_active', true)->orderBy('name')->get(),
            'medicationsCatalog' => MedicationCatalog::query()->where('is_active', true)->orderBy('name')->get(),
            'complicationTypes' => ComplicationType::query()->where('is_active', true)->orderBy('name')->get(),
            'vaccines' => Vaccine::query()->where('is_active', true)->where('applies_to', 'mother')->orderBy('name')->get(),
            'midwives' => User::role([RoleName::Midwife->value, RoleName::Supervisor->value])->orderBy('name')->get(),
            'auditRows' => $tab === 'activity'
                ? AuditLog::query()->where('auditable_type', 'mother')->where('auditable_id', $mother->id)->latest('created_at')->paginate(20)
                : null,
        ]);
    }

    public function edit(Mother $mother): View
    {
        $this->authorize('update', $mother);

        return view('mothers.edit', [
            'mother' => $mother,
            'areas' => Area::query()->where('is_active', true)->orderBy('name')->get(),
            'languages' => Language::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateMotherRequest $request, Mother $mother): RedirectResponse
    {
        $this->authorize('update', $mother);
        $this->mothers->update($mother, $request->validated(), $request->user());

        return redirect()->route('mothers.show', $mother)->with('success', __('mothers.saved'));
    }

    public function destroy(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('delete', $mother);
        $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->mothers->delete($mother, $request->string('reason')->toString());

        return redirect()->route('mothers.index')->with('success', __('mothers.saved'));
    }

    public function checkDuplicates(Request $request): JsonResponse
    {
        $this->authorize('create', Mother::class);

        return response()->json([
            'candidates' => $this->duplicates->find($request->all(), $request->user()),
        ]);
    }

    public function anonymiseIndex(): View
    {
        $this->authorize('anonymise', Mother::class);

        return view('mothers.anonymise', [
            'mothers' => $this->anonymiser->dueForReview(),
            'leads' => User::role(RoleName::ClinicalLead->value)->orderBy('name')->get(),
        ]);
    }

    public function anonymise(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('anonymise', Mother::class);
        $request->validate(['clinical_lead_id' => ['required', 'exists:users,id']]);
        $lead = User::query()->findOrFail($request->integer('clinical_lead_id'));
        $this->anonymiser->anonymise($mother, $request->user(), $lead);

        return back()->with('success', __('mothers.anonymised'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, string $language): array
    {
        $texts = [];
        foreach (ConsentType::cases() as $type) {
            try {
                $texts[$type->value] = $this->consents->currentText($type, $language);
            } catch (\Throwable) {
                $texts[$type->value] = ConsentText::query()->where('consent_type', $type)->where('language_code', $language)->first();
            }
        }

        $facilityIds = $this->scope->facilityIdsFor($request->user());
        $facilities = Facility::query()->where('status', 'active')->orderBy('name');
        if ($facilityIds !== null) {
            $facilities->whereIn('id', $facilityIds ?: [0]);
        }

        return [
            'texts' => $texts,
            'languages' => Language::query()->where('is_active', true)->orderBy('name')->get(),
            'areas' => Area::query()->where('is_active', true)->orderBy('name')->get(),
            'facilities' => $facilities->get(),
            'midwives' => User::role([RoleName::Midwife->value, RoleName::Supervisor->value])->orderBy('name')->get(),
            'conditionTypes' => ConditionType::query()->where('is_active', true)->orderBy('name')->get(),
            'allergyTypes' => AllergyType::query()->where('is_active', true)->orderBy('name')->get(),
            'switchedOff' => $this->risk->switchedOffRules(),
            'language' => $language,
        ];
    }
}
