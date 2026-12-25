<?php

namespace Tests\Feature\Mothers;

use App\Enums\MedicationFrequency;
use App\Enums\MedicationStatus;
use App\Enums\RiskLevel;
use App\Enums\RiskSource;
use App\Enums\RoleName;
use App\Enums\VaccinationSource;
use App\Exceptions\DomainException;
use App\Models\ConditionType;
use App\Models\Vaccine;
use App\Notifications\MotherBecameHighRiskNotification;
use App\Services\Mothers\HealthRecordService;
use App\Services\Mothers\RiskAssessmentService;
use Illuminate\Support\Facades\Notification;

class MotherHealthRiskTest extends MotherTestCase
{
    public function test_caesarean_count_greater_than_births_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic);
        $this->actingAs($admin);

        $this->expectException(DomainException::class);
        app(HealthRecordService::class)->saveHistory($mother, [
            'previous_pregnancies_count' => 1,
            'previous_births_count' => 1,
            'living_children_count' => 1,
            'caesarean_count' => 2,
        ]);
    }

    public function test_hiv_condition_is_restricted_and_hidden_without_sensitive_permission(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $hiv = ConditionType::query()->where('code', 'hiv')->firstOrFail();

        $this->actingAs($midwife);
        $row = app(HealthRecordService::class)->addCondition($mother, [
            'condition_type_id' => $hiv->id,
            'source' => 'self_reported',
        ]);
        $this->assertTrue($row->is_restricted);

        $this->actingAs($admin)
            ->get(route('mothers.show', [$mother, 'tab' => 'history']))
            ->assertSee(__('mothers.restricted_records', ['count' => 1]))
            ->assertDontSee('HIV');
    }

    public function test_medication_validation_and_nightly_complete_job(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic);
        $this->actingAs($admin);
        $health = app(HealthRecordService::class);

        try {
            $health->addMedication($mother, [
                'frequency' => MedicationFrequency::OnceDaily->value,
                'start_date' => now()->toDateString(),
            ]);
            $this->fail('Expected name required');
        } catch (DomainException $e) {
            $this->assertSame(__('mothers.medication_name_required'), $e->getMessage());
        }

        try {
            $health->addMedication($mother, [
                'name_free_text' => 'Iron',
                'frequency' => MedicationFrequency::OnceDaily->value,
                'start_date' => now()->toDateString(),
                'end_date' => now()->subDay()->toDateString(),
            ]);
            $this->fail('Expected end before start');
        } catch (DomainException $e) {
            $this->assertSame(__('mothers.medication_end_before_start'), $e->getMessage());
        }

        $med = $health->addMedication($mother, [
            'name_free_text' => 'Iron',
            'frequency' => MedicationFrequency::OnceDaily->value,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]);

        try {
            $health->stopMedication($med, '');
            $this->fail('Expected stop reason');
        } catch (DomainException $e) {
            $this->assertSame(__('mothers.stop_reason_required'), $e->getMessage());
        }

        $this->artisan('medications:complete-ended')->assertSuccessful();
        $this->assertSame(MedicationStatus::Completed, $med->fresh()->status);
    }

    public function test_duplicate_vaccine_dose_fails_with_existing_date(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic);
        $this->actingAs($admin);
        $td = Vaccine::query()->where('code', 'td')->firstOrFail();
        $date = now()->subDay()->toDateString();
        $health = app(HealthRecordService::class);
        $health->addVaccination($mother, [
            'vaccine_id' => $td->id,
            'dose_number' => 1,
            'given_date' => $date,
            'source' => VaccinationSource::Card->value,
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(__('mothers.dose_already_recorded', ['date' => $date]));
        $health->addVaccination($mother, [
            'vaccine_id' => $td->id,
            'dose_number' => 1,
            'given_date' => now()->toDateString(),
            'source' => VaccinationSource::Card->value,
        ]);
    }

    public function test_baby_only_condition_cannot_be_added_to_a_mother(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic);
        $this->actingAs($admin);
        $baby = ConditionType::query()->where('code', 'congenital_condition')->firstOrFail();

        $this->expectException(DomainException::class);
        app(HealthRecordService::class)->addCondition($mother, [
            'condition_type_id' => $baby->id,
        ]);
    }

    public function test_seeded_caesarean_rule_makes_high_risk_and_notifies_team(): void
    {
        Notification::fake();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'history' => [
                'previous_pregnancies_count' => 1,
                'previous_births_count' => 1,
                'living_children_count' => 1,
                'caesarean_count' => 1,
            ],
        ]);

        $pregnancy = $mother->activePregnancy->fresh();
        $this->assertSame(RiskLevel::High, $pregnancy->risk_level);
        $this->assertTrue($pregnancy->riskFactors()->where('source', RiskSource::Auto)->exists());
        $this->assertTrue($mother->fresh()->is_high_risk);
        Notification::assertSentTo($midwife, MotherBecameHighRiskNotification::class);
        Notification::assertSentTo($supervisor, MotherBecameHighRiskNotification::class);
    }

    public function test_short_birth_interval_adds_auto_factor_and_null_age_rule_does_not(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $lmp = now()->subWeeks(12);
        $mother = $this->registerMother($admin, $clinic, [
            'date_of_birth' => now()->subYears(16)->toDateString(),
            'pregnancy' => ['lmp_date' => $lmp->toDateString()],
            'history' => [
                'previous_pregnancies_count' => 1,
                'previous_births_count' => 1,
                'living_children_count' => 1,
                'last_delivery_date' => $lmp->copy()->subMonths(18)->toDateString(),
            ],
        ]);

        $codes = $mother->activePregnancy->riskFactors()->with('factor')->get()->pluck('factor.code');
        $this->assertTrue($codes->contains('short_gap_since_last_birth'));
        $this->assertFalse($codes->contains('very_young_mother'));
    }

    public function test_midwife_can_set_high_but_not_normal_over_auto_high_supervisor_can(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'history' => [
                'previous_pregnancies_count' => 1,
                'previous_births_count' => 1,
                'living_children_count' => 1,
                'caesarean_count' => 1,
            ],
        ]);
        $risk = app(RiskAssessmentService::class);

        try {
            $risk->override($mother->activePregnancy, RiskLevel::Normal, 'Looks fine', $midwife);
            $this->fail('Midwife should not lower auto high');
        } catch (DomainException $e) {
            $this->assertSame(403, $e->status);
        }

        $risk->override($mother->activePregnancy->fresh(), RiskLevel::Normal, 'Reviewed', $supervisor);
        $this->assertSame(RiskLevel::Normal, $mother->activePregnancy->fresh()->risk_level);

        $plain = $this->registerMother($admin, $clinic, [
            'first_name' => 'Plain',
            'phone' => '0912 888 777',
            'primary_midwife_id' => $midwife->id,
        ]);
        $risk->override($plain->activePregnancy, RiskLevel::High, 'Clinical concern', $midwife);
        $this->assertSame(RiskLevel::High, $plain->activePregnancy->fresh()->risk_level);
    }

    public function test_removing_the_condition_that_caused_an_auto_factor_returns_risk_to_normal(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic);
        $this->actingAs($admin);
        $diabetes = ConditionType::query()->where('code', 'diabetes')->firstOrFail();
        $health = app(HealthRecordService::class);
        $row = $health->addCondition($mother, ['condition_type_id' => $diabetes->id]);
        $this->assertSame(RiskLevel::High, $mother->activePregnancy->fresh()->risk_level);

        $health->resolveCondition($row);
        $this->assertSame(RiskLevel::Normal, $mother->activePregnancy->fresh()->risk_level);
        $this->assertFalse($mother->fresh()->is_high_risk);
    }
}
