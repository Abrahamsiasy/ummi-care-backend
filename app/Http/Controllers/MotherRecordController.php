<?php

namespace App\Http\Controllers;

use App\Enums\ConsentMethod;
use App\Enums\ConsentType;
use App\Enums\MotherStatus;
use App\Enums\PregnancyStatus;
use App\Enums\RiskLevel;
use App\Enums\UnassignReason;
use App\Models\Facility;
use App\Models\HealthCondition;
use App\Models\Medication;
use App\Models\Mother;
use App\Models\MotherMidwifeAssignment;
use App\Models\User;
use App\Rules\Mothers\HistoryRules;
use App\Services\Mothers\ConsentService;
use App\Services\Mothers\HealthRecordService;
use App\Services\Mothers\MotherAssignmentService;
use App\Services\Mothers\MotherService;
use App\Services\Mothers\PregnancyService;
use App\Services\Mothers\RiskAssessmentService;
use App\Services\Mothers\TransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MotherRecordController extends Controller
{
    public function __construct(
        private ConsentService $consents,
        private HealthRecordService $health,
        private PregnancyService $pregnancies,
        private RiskAssessmentService $risk,
        private MotherAssignmentService $assignments,
        private TransferService $transfers,
        private MotherService $mothers,
    ) {}

    public function storeConsent(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('update', $mother);
        $data = $request->validate([
            'consent_type' => ['required'],
            'granted' => ['required', 'boolean'],
            'method' => ['required'],
            'given_by_name' => ['nullable', 'string'],
            'given_by_relationship' => ['nullable', 'string'],
            'witnessed_by' => ['nullable', 'exists:users,id'],
            'language_code' => ['nullable'],
        ]);
        $this->consents->record($mother, $data, $request->user());

        return back()->with('success', __('mothers.saved'));
    }

    public function withdrawConsent(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('update', $mother);
        $data = $request->validate([
            'consent_type' => ['required'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $this->consents->withdraw($mother, ConsentType::from($data['consent_type']), $data['reason'], $request->user(), ConsentMethod::VerbalWitnessed);

        return back()->with('success', __('mothers.saved'));
    }

    public function saveHistory(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('recordHealth', $mother);
        $this->health->saveHistory($mother, $request->validate(HistoryRules::rules()));

        return back()->with('success', __('mothers.saved'));
    }

    public function storeCondition(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('recordHealth', $mother);
        $this->health->addCondition($mother, $request->validate([
            'condition_type_id' => ['required', 'exists:condition_types,id'],
            'other_name' => ['nullable', 'string'],
            'status' => ['nullable'],
            'diagnosed_date' => ['nullable', 'date'],
            'source' => ['nullable'],
            'details' => ['nullable', 'string'],
        ]));

        return back()->with('success', __('mothers.saved'));
    }

    public function resolveCondition(Request $request, Mother $mother, HealthCondition $condition): RedirectResponse
    {
        $this->authorize('recordHealth', $mother);
        abort_unless($condition->subject_id === $mother->id && $condition->subject_type === 'mother', 404);
        $this->health->resolveCondition($condition);

        return back()->with('success', __('mothers.saved'));
    }

    public function storeAllergy(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('recordHealth', $mother);
        $this->health->addAllergy($mother, $request->validate([
            'allergy_type_id' => ['required', 'exists:allergy_types,id'],
            'other_name' => ['nullable', 'string'],
            'reaction' => ['nullable', 'string'],
            'severity' => ['nullable'],
        ]));

        return back()->with('success', __('mothers.saved'));
    }

    public function storeMedication(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('recordHealth', $mother);
        $this->health->addMedication($mother, $request->validate([
            'medication_catalog_id' => ['nullable', 'exists:medication_catalog,id'],
            'name_free_text' => ['nullable', 'string'],
            'frequency' => ['required'],
            'route' => ['nullable'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date'],
            'prescriber_type' => ['nullable'],
        ]));

        return back()->with('success', __('mothers.saved'));
    }

    public function stopMedication(Request $request, Mother $mother, Medication $medication): RedirectResponse
    {
        $this->authorize('recordHealth', $mother);
        abort_unless($medication->subject_id === $mother->id && $medication->subject_type === 'mother', 404);
        $request->validate(['reason' => ['required', 'string']]);
        $this->health->stopMedication($medication, $request->string('reason')->toString());

        return back()->with('success', __('mothers.saved'));
    }

    public function storeComplication(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('recordHealth', $mother);
        $this->health->addComplication($mother, $request->validate([
            'complication_type_id' => ['required', 'exists:complication_types,id'],
            'detected_date' => ['required', 'date'],
            'severity' => ['nullable'],
            'other_name' => ['nullable', 'string'],
        ]));

        return back()->with('success', __('mothers.saved'));
    }

    public function storeVaccination(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('recordHealth', $mother);
        $this->health->addVaccination($mother, $request->validate([
            'vaccine_id' => ['required', 'exists:vaccines,id'],
            'dose_number' => ['required', 'integer', 'min:1'],
            'given_date' => ['required', 'date'],
            'source' => ['required'],
            'given_by_user_id' => ['nullable', 'exists:users,id'],
            'batch_number' => ['nullable', 'string'],
        ]));

        return back()->with('success', __('mothers.saved'));
    }

    public function updatePregnancy(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('recordHealth', $mother);
        $pregnancy = $mother->activePregnancy;
        abort_unless($pregnancy, 404);
        $this->pregnancies->update($pregnancy, $request->validate([
            'lmp_date' => ['nullable', 'date'],
            'edd_date' => ['nullable', 'date'],
            'edd_method' => ['nullable'],
            'fetuses_count' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]));

        return back()->with('success', __('mothers.saved'));
    }

    public function endPregnancy(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('recordHealth', $mother);
        $pregnancy = $mother->activePregnancy;
        abort_unless($pregnancy, 404);
        $data = $request->validate([
            'ended_reason' => ['nullable'],
            'outcome_date' => ['required', 'date'],
        ]);
        $this->pregnancies->changeStatus($pregnancy, PregnancyStatus::EndedEarly, $data['ended_reason'] ?? null, $data['outcome_date']);

        return back()->with('success', __('mothers.saved'));
    }

    public function overrideRisk(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('recordHealth', $mother);
        $data = $request->validate([
            'risk_level' => ['required'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $level = RiskLevel::from($data['risk_level']);
        if ($level === RiskLevel::Normal) {
            $this->authorize('overrideRiskNormal', $mother);
        }
        $this->risk->override($mother->activePregnancy, $level, $data['reason'], $request->user());

        return back()->with('success', __('mothers.saved'));
    }

    public function returnRisk(Mother $mother): RedirectResponse
    {
        $this->authorize('recordHealth', $mother);
        $this->risk->returnToAutomatic($mother->activePregnancy);

        return back()->with('success', __('mothers.saved'));
    }

    public function assignMidwife(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('assign', $mother);
        $data = $request->validate([
            'midwife_id' => ['required', 'exists:users,id'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);
        $this->assignments->assign($mother, User::query()->findOrFail($data['midwife_id']), $request->user(), $request->boolean('is_primary'));

        return back()->with('success', __('mothers.saved'));
    }

    public function endAssignment(Request $request, Mother $mother, MotherMidwifeAssignment $assignment): RedirectResponse
    {
        $this->authorize('assign', $mother);
        abort_unless($assignment->mother_id === $mother->id, 404);
        $this->assignments->end($assignment, $request->user(), UnassignReason::Other);

        return back()->with('success', __('mothers.saved'));
    }

    public function changePrimary(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('assign', $mother);
        $data = $request->validate(['midwife_id' => ['required', 'exists:users,id']]);
        $this->assignments->changePrimary($mother, User::query()->findOrFail($data['midwife_id']), $request->user(), true);

        return back()->with('success', __('mothers.saved'));
    }

    public function transferForm(Mother $mother): View
    {
        $this->authorize('transfer', $mother);

        return view('mothers.transfer', [
            'mother' => $mother,
            'facilities' => Facility::query()->where('status', 'active')->orderBy('name')->get(),
            'midwives' => User::role('midwife')->orderBy('name')->get(),
        ]);
    }

    public function transfer(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('transfer', $mother);
        $this->transfers->transfer($mother, $request->validate([
            'to_facility_id' => ['nullable', 'exists:facilities,id'],
            'to_midwife_id' => ['nullable', 'exists:users,id'],
            'to_outside_name' => ['nullable', 'string', 'max:150'],
            'reason' => ['required', 'string', 'max:255'],
        ]), $request->user());

        return redirect()->route('mothers.show', $mother)->with('success', __('mothers.transferred'));
    }

    public function changeStatus(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('transfer', $mother);
        $data = $request->validate([
            'status' => ['required'],
            'deceased_date' => ['nullable', 'date'],
        ]);
        $this->mothers->changeStatus($mother, MotherStatus::from($data['status']), $request->user(), $data['deceased_date'] ?? null);

        return back()->with('success', __('mothers.saved'));
    }
}
