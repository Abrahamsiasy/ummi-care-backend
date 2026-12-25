<?php

namespace App\Http\Controllers;

use App\Enums\AttendantType;
use App\Enums\BabySex;
use App\Enums\BirthOutcome;
use App\Enums\ConditionCategory;
use App\Enums\DeliveryInfoSource;
use App\Enums\DeliveryMode;
use App\Enums\DeliveryPlaceType;
use App\Enums\FeedingType;
use App\Enums\MotherDeliveryOutcome;
use App\Enums\RoleName;
use App\Models\ComplicationType;
use App\Models\ConditionType;
use App\Models\Delivery;
use App\Models\Facility;
use App\Models\MedicationCatalog;
use App\Models\Mother;
use App\Models\User;
use App\Services\Babies\DeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function __construct(private DeliveryService $deliveries) {}

    public function create(Mother $mother): View
    {
        $this->authorize('create', [Delivery::class, $mother]);
        $pregnancy = $mother->pregnancies()->latest('id')->firstOrFail();

        return view('deliveries.create', $this->formData($mother, $pregnancy));
    }

    public function store(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('create', [Delivery::class, $mother]);
        $request->merge([
            'babies' => collect($request->input('babies', []))->filter(fn ($row) => filled($row['birth_outcome'] ?? null) && filled($row['sex'] ?? null))->values()->all(),
            'complications' => collect($request->input('complications', []))->filter(fn ($row) => filled($row['complication_type_id'] ?? null))->values()->all(),
            'medications' => collect($request->input('medications', []))->filter(fn ($row) => filled($row['medication_catalog_id'] ?? null) || filled($row['name_free_text'] ?? null))->values()->all(),
        ]);
        $payload = $this->validated($request);
        $payload['pregnancy_id'] = $request->integer('pregnancy_id') ?: $mother->pregnancies()->latest('id')->value('id');
        $delivery = $this->deliveries->record($payload, $request->user());

        $redirect = redirect()->route('mothers.show', [$mother, 'tab' => 'deliveries'])->with('success', __('babies.delivery_saved'));
        if ($delivery->warnings !== []) {
            $redirect->with('warning', implode(' ', $delivery->warnings));
        }

        return $redirect;
    }

    public function edit(Delivery $delivery): View
    {
        $this->authorize('update', $delivery);

        return view('deliveries.edit', [
            'delivery' => $delivery->load(['mother', 'babies', 'pregnancy']),
        ] + $this->formData($delivery->mother, $delivery->pregnancy));
    }

    public function update(Request $request, Delivery $delivery): RedirectResponse
    {
        $this->authorize('update', $delivery);
        $this->deliveries->update($delivery, $request->validate([
            'delivery_date' => ['required', 'date'],
            'delivery_time' => ['nullable'],
            'place_type' => ['required'],
            'facility_id' => ['nullable', 'exists:facilities,id'],
            'place_other_text' => ['nullable', 'string', 'max:150'],
            'attendant_type' => ['required'],
            'attended_by_user_id' => ['nullable', 'exists:users,id'],
            'attendant_name' => ['nullable', 'string', 'max:150'],
            'delivery_mode' => ['required'],
            'mother_outcome' => ['required'],
            'mother_death_date' => ['nullable', 'date'],
            'source' => ['required'],
            'notes' => ['nullable', 'string'],
        ]), $request->user());

        return redirect()->route('mothers.show', [$delivery->mother, 'tab' => 'deliveries'])->with('success', __('babies.delivery_updated'));
    }

    public function destroy(Request $request, Delivery $delivery): RedirectResponse
    {
        $this->authorize('delete', $delivery);
        $mother = $delivery->mother;
        $this->deliveries->delete($delivery, $request->user());

        return redirect()->route('mothers.show', [$mother, 'tab' => 'deliveries'])->with('success', __('babies.delivery_deleted'));
    }

    public function addBaby(Request $request, Delivery $delivery): RedirectResponse
    {
        $this->authorize('amendLocked', $delivery);
        $this->deliveries->addBaby($delivery, $request->all(), $request->user(), $request->string('reason')->toString());

        return back()->with('success', __('babies.baby_saved'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'pregnancy_id' => ['nullable', 'exists:pregnancies,id'],
            'delivery_date' => ['required', 'date'],
            'delivery_time' => ['nullable'],
            'place_type' => ['required'],
            'facility_id' => ['nullable', 'exists:facilities,id'],
            'place_other_text' => ['nullable', 'string', 'max:150'],
            'attendant_type' => ['required'],
            'attended_by_user_id' => ['nullable', 'exists:users,id'],
            'attendant_name' => ['nullable', 'string', 'max:150'],
            'delivery_mode' => ['required'],
            'labour_duration_hours' => ['nullable', 'numeric'],
            'estimated_blood_loss_ml' => ['nullable', 'integer'],
            'placenta_complete' => ['nullable', 'boolean'],
            'babies_born_count' => ['required', 'integer', 'min:1', 'max:5'],
            'mother_outcome' => ['required'],
            'mother_death_date' => ['nullable', 'date'],
            'source' => ['required'],
            'notes' => ['nullable', 'string'],
            'babies' => ['required', 'array', 'min:1'],
            'babies.*.birth_outcome' => ['required'],
            'babies.*.sex' => ['required'],
            'babies.*.first_name' => ['nullable', 'string', 'max:80'],
            'babies.*.last_name' => ['nullable', 'string', 'max:80'],
            'babies.*.gestation_weeks_at_birth' => ['nullable', 'integer'],
            'babies.*.birth_weight_g' => ['nullable', 'integer'],
            'babies.*.birth_length_cm' => ['nullable', 'numeric'],
            'babies.*.head_circumference_cm' => ['nullable', 'numeric'],
            'babies.*.apgar_1min' => ['nullable', 'integer'],
            'babies.*.apgar_5min' => ['nullable', 'integer'],
            'babies.*.current_feeding_type' => ['nullable'],
            'babies.*.birth_defects_present' => ['nullable', 'boolean'],
            'babies.*.congenital_condition_type_id' => ['nullable', 'exists:condition_types,id'],
            'babies.*.caregiver_name' => ['nullable', 'string', 'max:150'],
            'babies.*.caregiver_relationship' => ['nullable', 'string', 'max:50'],
            'babies.*.caregiver_phone' => ['nullable', 'string'],
            'babies.*.notes' => ['nullable', 'string'],
            'complications' => ['nullable', 'array'],
            'medications' => ['nullable', 'array'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Mother $mother, $pregnancy): array
    {
        return [
            'mother' => $mother,
            'pregnancy' => $pregnancy,
            'places' => DeliveryPlaceType::cases(),
            'attendants' => AttendantType::cases(),
            'modes' => DeliveryMode::cases(),
            'outcomes' => MotherDeliveryOutcome::cases(),
            'sources' => DeliveryInfoSource::cases(),
            'sexes' => BabySex::cases(),
            'birthOutcomes' => BirthOutcome::cases(),
            'feedingTypes' => FeedingType::cases(),
            'facilities' => Facility::query()->orderBy('name')->get(),
            'midwives' => User::role(RoleName::Midwife->value)->orderBy('name')->get(),
            'complicationTypes' => ComplicationType::query()->where('is_active', true)->whereIn('applies_to', ['delivery', 'postnatal_mother'])->orderBy('name')->get(),
            'medicationsCatalog' => MedicationCatalog::query()->where('is_active', true)->orderBy('name')->get(),
            'congenitalTypes' => ConditionType::query()->where('is_active', true)->where('category', ConditionCategory::Congenital)->orderBy('name')->get(),
            'defaultSource' => $pregnancy->status->value === 'delivered' ? DeliveryInfoSource::MotherReport : DeliveryInfoSource::RecordedAtBirth,
        ];
    }
}
