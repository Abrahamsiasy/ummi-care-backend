<?php

namespace App\Http\Controllers;

use App\Enums\BabySex;
use App\Enums\BabyStatus;
use App\Enums\RoleName;
use App\Models\AllergyType;
use App\Models\AuditLog;
use App\Models\Baby;
use App\Models\ComplicationType;
use App\Models\ConditionType;
use App\Models\Facility;
use App\Models\IllnessType;
use App\Models\MedicationCatalog;
use App\Models\User;
use App\Models\Vaccine;
use App\Models\Visit;
use App\Services\Babies\BabyService;
use App\Services\Babies\DeliveryService;
use App\Services\Babies\GrowthService;
use App\Services\Babies\GrowthStandardService;
use App\Services\Babies\IllnessService;
use App\Services\Mothers\HealthRecordService;
use App\Services\ScheduleQueries;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BabyController extends Controller
{
    public function __construct(
        private BabyService $babies,
        private GrowthService $growth,
        private GrowthStandardService $standards,
        private IllnessService $illnesses,
        private HealthRecordService $health,
        private DeliveryService $deliveries,
        private ScheduleQueries $schedules,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Baby::class);

        $query = Baby::query()->visibleTo($request->user())->with(['mother.facility', 'growthMeasurements']);

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($inner) use ($q): void {
                $inner->where('baby_number', 'like', '%'.$q.'%')
                    ->orWhere('first_name', 'like', '%'.$q.'%')
                    ->orWhere('last_name', 'like', '%'.$q.'%')
                    ->orWhereHas('mother', function ($mother) use ($q): void {
                        $mother->where('mother_number', 'like', '%'.$q.'%')
                            ->orWhere('first_name', 'like', '%'.$q.'%')
                            ->orWhere('last_name', 'like', '%'.$q.'%');
                    });
            });
        }
        if ($request->filled('facility_id')) {
            $query->whereHas('mother', fn ($mother) => $mother->where('facility_id', $request->integer('facility_id')));
        }
        if ($request->filled('midwife_id')) {
            $query->whereHas('mother.activeMidwifeAssignments', fn ($assignment) => $assignment->where('midwife_id', $request->integer('midwife_id')));
        }
        if ($request->filled('sex')) {
            $query->where('sex', $request->string('sex'));
        }
        if ($request->boolean('preterm')) {
            $query->where('is_preterm', true);
        }
        if ($request->boolean('low_birth_weight')) {
            $query->where('is_low_birth_weight', true);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('age_band')) {
            $band = $request->string('age_band')->toString();
            $query->where('birth_outcome', 'live_birth');
            match ($band) {
                '0_28' => $query->whereDate('birth_date', '>=', now()->subDays(28)),
                '29_365' => $query->whereDate('birth_date', '<', now()->subDays(28))->whereDate('birth_date', '>=', now()->subYear()),
                'over_1y' => $query->whereDate('birth_date', '<', now()->subYear()),
                default => null,
            };
        }

        return view('babies.index', [
            'babies' => $query->orderByDesc('birth_date')->paginate(20)->withQueryString(),
            'facilities' => Facility::query()->orderBy('name')->get(),
            'midwives' => User::role(RoleName::Midwife->value)->orderBy('name')->get(),
            'statuses' => BabyStatus::cases(),
            'sexes' => BabySex::cases(),
        ]);
    }

    public function show(Request $request, Baby $baby): View
    {
        $this->authorize('view', $baby);
        $this->babies->recordView($baby);

        $tab = $request->string('tab', 'summary')->toString();
        if ($tab === 'activity') {
            $this->authorize('audit.view');
        }

        $baby->load([
            'mother.facility', 'mother.assignedMidwives', 'delivery',
            'growthMeasurements', 'illnesses.type',
            'conditions.type', 'allergies.type', 'medications.catalog',
            'complications.type', 'vaccinations.vaccine',
        ]);

        $latest = $baby->growthMeasurements->last();

        return view('babies.show', [
            'baby' => $baby,
            'tab' => $tab,
            'canSensitive' => $request->user()->can('viewSensitive', $baby),
            'locked' => $this->babies->isEditLocked($baby),
            'flags' => $latest ? $this->growth->flags($latest) : [],
            'chart' => $this->standards->weightForAgeCurve($baby->sex),
            'muacFromMonths' => (int) Settings::get('clinical.muac_from_months', 6),
            'conditionTypes' => ConditionType::query()->where('is_active', true)->whereIn('applies_to', ['baby', 'both'])->orderBy('name')->get(),
            'allergyTypes' => AllergyType::query()->where('is_active', true)->orderBy('name')->get(),
            'medicationsCatalog' => MedicationCatalog::query()->where('is_active', true)->orderBy('name')->get(),
            'complicationTypes' => ComplicationType::query()->where('is_active', true)->where('applies_to', 'baby')->orderBy('name')->get(),
            'vaccines' => Vaccine::query()->where('is_active', true)->where('applies_to', 'baby')->orderBy('name')->get(),
            'scheduleItems' => $tab === 'schedule' ? $this->schedules->forSubject($baby) : collect(),
            'visits' => $tab === 'visits' ? Visit::query()->where('baby_id', $baby->id)->with(['scheduleItem', 'performedBy'])->latest('visit_date')->get() : collect(),
            'schedulePending' => $baby->schedule_status?->value === 'pending',
            'illnessTypes' => IllnessType::query()->where('is_active', true)->orderBy('name')->get(),
            'auditRows' => $tab === 'activity'
                ? AuditLog::query()->where('auditable_type', 'baby')->where('auditable_id', $baby->id)->latest('created_at')->paginate(20)
                : null,
        ]);
    }

    public function update(Request $request, Baby $baby): RedirectResponse
    {
        $this->authorize('update', $baby);
        $this->babies->updateProfile($baby, $request->validate([
            'first_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'sex' => ['required'],
            'caregiver_name' => ['nullable', 'string', 'max:150'],
            'caregiver_relationship' => ['nullable', 'string', 'max:50'],
            'caregiver_phone' => ['nullable', 'string'],
            'birth_registration_done' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]));

        return back()->with('success', __('babies.baby_saved'));
    }

    public function updateBirth(Request $request, Baby $baby): RedirectResponse
    {
        $this->authorize('updateBirth', $baby);
        $this->babies->updateBirthDetails($baby, $request->validate([
            'gestation_weeks_at_birth' => ['nullable', 'integer'],
            'birth_weight_g' => ['nullable', 'integer'],
            'birth_length_cm' => ['nullable', 'numeric'],
            'head_circumference_cm' => ['nullable', 'numeric'],
            'apgar_1min' => ['nullable', 'integer'],
            'apgar_5min' => ['nullable', 'integer'],
            'current_feeding_type' => ['nullable'],
            'birth_defects_present' => ['nullable', 'boolean'],
        ]), $request->user());

        return back()->with('success', __('babies.baby_saved'));
    }

    public function changeStatus(Request $request, Baby $baby): RedirectResponse
    {
        $this->authorize('changeStatus', $baby);
        $to = BabyStatus::from($request->string('status')->toString());
        if ($to === BabyStatus::LostToFollowUp) {
            $this->authorize('markLost', $baby);
        }
        $this->babies->changeStatus($baby, $to, $request->all(), $request->user());

        return back()->with('success', __('babies.status_saved'));
    }

    public function storeGrowth(Request $request, Baby $baby): RedirectResponse
    {
        $this->authorize('recordHealth', $baby);
        $measurement = $this->growth->record($baby, $request->validate([
            'measured_on' => ['required', 'date'],
            'weight_kg' => ['nullable', 'numeric'],
            'length_cm' => ['nullable', 'numeric'],
            'head_circumference_cm' => ['nullable', 'numeric'],
            'muac_cm' => ['nullable', 'numeric'],
            'source' => ['required'],
            'measured_by' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]));

        $redirect = back()->with('success', __('babies.growth_saved'));
        if ($measurement->warnings !== []) {
            $redirect->with('warning', implode(' ', $measurement->warnings));
        }

        return $redirect;
    }

    public function storeIllness(Request $request, Baby $baby): RedirectResponse
    {
        $this->authorize('recordHealth', $baby);
        $this->illnesses->record($baby, $request->validate([
            'illness_type_id' => ['required', 'exists:illness_types,id'],
            'other_name' => ['nullable', 'string', 'max:150'],
            'onset_date' => ['required', 'date'],
            'severity' => ['required'],
            'symptoms' => ['nullable', 'string'],
            'treatment' => ['nullable', 'string'],
            'treated_at' => ['required'],
            'outcome' => ['required'],
            'resolved_date' => ['nullable', 'date'],
            'death_date' => ['nullable', 'date'],
            'death_cause' => ['nullable', 'string'],
        ]), $request->user());

        return back()->with('success', __('babies.illness_saved'));
    }

    public function storeCondition(Request $request, Baby $baby): RedirectResponse
    {
        $this->authorize('recordHealth', $baby);
        $this->health->addCondition($baby, $request->validate([
            'condition_type_id' => ['required', 'exists:condition_types,id'],
            'other_name' => ['nullable', 'string'],
            'diagnosed_date' => ['nullable', 'date'],
        ]));

        return back()->with('success', __('babies.baby_saved'));
    }

    public function storeAllergy(Request $request, Baby $baby): RedirectResponse
    {
        $this->authorize('recordHealth', $baby);
        $this->health->addAllergy($baby, $request->validate([
            'allergy_type_id' => ['required', 'exists:allergy_types,id'],
            'other_name' => ['nullable', 'string'],
            'reaction' => ['nullable', 'string'],
            'severity' => ['nullable'],
        ]));

        return back()->with('success', __('babies.baby_saved'));
    }

    public function storeMedication(Request $request, Baby $baby): RedirectResponse
    {
        $this->authorize('recordHealth', $baby);
        $this->health->addMedication($baby, $request->validate([
            'medication_catalog_id' => ['nullable', 'exists:medication_catalog,id'],
            'name_free_text' => ['nullable', 'string'],
            'frequency' => ['required'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date'],
        ]));

        return back()->with('success', __('babies.baby_saved'));
    }

    public function storeComplication(Request $request, Baby $baby): RedirectResponse
    {
        $this->authorize('recordHealth', $baby);
        $this->health->addComplication($baby, $request->validate([
            'complication_type_id' => ['required', 'exists:complication_types,id'],
            'detected_date' => ['required', 'date'],
            'severity' => ['nullable'],
        ]));

        return back()->with('success', __('babies.baby_saved'));
    }

    public function storeVaccination(Request $request, Baby $baby): RedirectResponse
    {
        $this->authorize('recordHealth', $baby);
        $this->health->addVaccination($baby, $request->validate([
            'vaccine_id' => ['required', 'exists:vaccines,id'],
            'dose_number' => ['required', 'integer'],
            'given_date' => ['required', 'date'],
            'source' => ['required'],
            'given_by_user_id' => ['nullable', 'exists:users,id'],
            'batch_number' => ['nullable', 'string'],
        ]));

        return back()->with('success', __('babies.baby_saved'));
    }

    public function destroy(Request $request, Baby $baby): RedirectResponse
    {
        $this->authorize('amendLocked', $baby);
        $this->deliveries->removeBaby($baby, $request->user(), $request->string('reason')->toString());

        return redirect()->route('mothers.show', [$baby->mother, 'tab' => 'deliveries'])->with('success', __('babies.baby_saved'));
    }
}
