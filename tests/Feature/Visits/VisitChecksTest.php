<?php

namespace Tests\Feature\Visits;

use App\Enums\DangerSignAppliesTo;
use App\Enums\RoleName;
use App\Enums\ScheduleItemStatus;
use App\Exceptions\DomainException;
use App\Models\AuditLog;
use App\Models\DangerSign;
use App\Models\LabTestType;
use App\Models\MedicationCatalog;
use App\Models\ScheduleItem;
use App\Models\User;
use App\Models\Vaccine;
use App\Notifications\EmergencyDangerSignNotification;
use App\Notifications\RestrictedResultFollowUpNotification;
use App\Services\Mothers\MotherAssignmentService;
use App\Services\Settings;
use App\Services\VisitService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class VisitChecksTest extends VisitTestCase
{
    public function test_saving_without_answering_every_danger_sign_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 001']);

        $this->expectException(DomainException::class);
        app(VisitService::class)->record($this->ancPayload($mother, $midwife, ['danger_signs' => []]), $midwife);
    }

    public function test_present_suggests_referral_sign_needs_a_referral_or_skip_reason(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 002']);
        $sign = DangerSign::query()->where('code', 'baby_moving_less')->firstOrFail();

        try {
            app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
                'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::Pregnancy, [$sign->id]),
            ]), $midwife);
            $this->fail('A suggested referral without a skip reason should fail');
        } catch (DomainException $e) {
            $this->assertSame(__('visits.referral_or_skip_required'), $e->getMessage());
        }

        $visit = app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
            'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::Pregnancy, [$sign->id]),
            'referral_skip_reason' => 'No transport',
        ]), $midwife);
        $this->assertTrue($visit->has_danger_signs);
        $this->assertStringContainsString('Referral not made: No transport', (string) $visit->notes);
    }

    public function test_emergency_danger_sign_notifies_supervisors_other_midwives_and_clinical_lead(): void
    {
        Notification::fake();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $other = $this->midwifeAt($clinic);
        $supervisor = $this->supervisorAt($clinic);
        $lead = User::factory()->role(RoleName::ClinicalLead)->create();
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 003']);
        app(MotherAssignmentService::class)->assign($mother, $other, $admin);
        $sign = DangerSign::query()->where('code', 'vaginal_bleeding')->firstOrFail();

        $visit = app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
            'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::Pregnancy, [$sign->id]),
            'referral_skip_reason' => 'Family arranging transport',
        ]), $midwife);

        Notification::assertSentTo($supervisor, EmergencyDangerSignNotification::class);
        Notification::assertSentTo($other, EmergencyDangerSignNotification::class);
        Notification::assertSentTo($lead, EmergencyDangerSignNotification::class);
        Notification::assertNotSentTo($midwife, EmergencyDangerSignNotification::class);
        $this->assertTrue($visit->has_danger_signs);
        // SMS to supervisors belongs to module 08.
    }

    public function test_vaccine_without_batch_fails_and_with_batch_completes_the_schedule_item(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 004']);
        $vaccine = Vaccine::query()->where('code', 'td')->firstOrFail();
        $item = ScheduleItem::query()->create([
            'subject_type' => 'mother',
            'subject_id' => $mother->id,
            'mother_id' => $mother->id,
            'pregnancy_id' => $mother->activePregnancy->id,
            'applies_to' => 'pregnancy',
            'event_type' => 'vaccine_dose',
            'label' => 'Td 1',
            'condition' => 'always',
            'send_reminder' => true,
            'anchor_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'window_start' => now()->subDays(7)->toDateString(),
            'window_end' => now()->addDays(7)->toDateString(),
            'is_manual' => true,
            'status' => 'due',
            'status_changed_at' => now(),
            'completed_late' => false,
            'vaccine_id' => $vaccine->id,
            'dose_number' => 1,
        ]);

        try {
            app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
                'vaccinations' => [['vaccine_id' => $vaccine->id, 'dose_number' => 1]],
            ]), $midwife);
            $this->fail('A vaccine without a batch number should fail');
        } catch (DomainException $e) {
            $this->assertSame(__('visits.batch_required'), $e->getMessage());
        }

        $visit = app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
            'vaccinations' => [['vaccine_id' => $vaccine->id, 'dose_number' => 1, 'batch_number' => 'TD-100']],
        ]), $midwife);

        $this->assertSame($visit->id, $visit->vaccinations()->first()->visit_id);
        $this->assertSame(ScheduleItemStatus::Completed, $item->fresh()->status);
    }

    public function test_iron_and_folic_acid_at_a_visit_creates_a_linked_medication(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 005']);
        $iron = MedicationCatalog::query()->where('code', 'iron_folic_acid')->firstOrFail();

        $visit = app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
            'medications' => [['medication_catalog_id' => $iron->id]],
        ]), $midwife);

        $this->assertSame(1, $visit->medications()->count());
        $this->assertSame($iron->id, $visit->medications()->first()->medication_catalog_id);
    }

    public function test_hiv_result_is_encrypted_restricted_and_hidden_without_sensitive_permission(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $clerk = $this->makeStaff(RoleName::DataClerk, [], $clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 006']);
        $hiv = LabTestType::query()->where('code', 'hiv_test')->firstOrFail();

        $visit = app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
            'lab_results' => [['lab_test_type_id' => $hiv->id, 'result_value' => 'negative']],
        ]), $midwife);

        $lab = $visit->labResults()->first();
        $this->assertTrue($lab->is_restricted);
        $this->assertSame('negative', $lab->result_value);
        $this->assertNotSame('negative', DB::table('lab_results')->where('id', $lab->id)->value('result_value'));

        $this->actingAs($clerk)->get(route('visits.show', $visit))
            ->assertOk()
            ->assertSee(__('visits.restricted'))
            ->assertDontSee('HIV');
    }

    public function test_select_lab_result_outside_the_options_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 007']);
        $urine = LabTestType::query()->where('code', 'urine_protein')->firstOrFail();

        $this->expectException(DomainException::class);
        app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
            'lab_results' => [['lab_test_type_id' => $urine->id, 'result_value' => '++++']],
        ]), $midwife);
    }

    public function test_bp_alerts_follow_seeded_thresholds_and_null_settings_compute_none(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 008']);

        $high = app(VisitService::class)->record($this->ancPayload($mother, $midwife, ['anc' => ['bp_systolic' => 150, 'bp_diastolic' => 95]]), $midwife);
        $this->assertTrue($high->has_alerts);

        $either = app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
            'anc' => ['bp_systolic' => 130, 'bp_diastolic' => 92],
        ]), $midwife);
        $this->assertTrue($either->has_alerts);

        $normal = app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
            'anc' => ['bp_systolic' => 130, 'bp_diastolic' => 85],
        ]), $midwife);
        $this->assertFalse($normal->has_alerts);

        Settings::set('alerts.bp_systolic_high', null);
        Settings::set('alerts.bp_diastolic_high', null);
        $none = app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
            'anc' => ['bp_systolic' => 150, 'bp_diastolic' => 95],
        ]), $midwife);
        $this->assertFalse($none->has_alerts);
    }

    public function test_newborn_temperature_and_breathing_alerts(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 009']);
        $baby = $this->recordDelivery($midwife, $mother)->babies()->first();
        $signs = $this->answeredSigns(DangerSignAppliesTo::Newborn);

        $cold = app(VisitService::class)->record([
            'visit_type' => 'baby_checkup',
            'mother_id' => $mother->id,
            'baby_id' => $baby->id,
            'visit_date' => now()->toDateString(),
            'location_type' => 'home',
            'performed_by_user_id' => $midwife->id,
            'danger_signs' => $signs,
            'baby_checkup' => ['feeding_type' => 'exclusive_breastfeeding', 'temperature_c' => 35.4],
        ], $midwife);
        $this->assertTrue($cold->has_alerts);

        $fast = app(VisitService::class)->record([
            'visit_type' => 'baby_checkup',
            'mother_id' => $mother->id,
            'baby_id' => $baby->id,
            'visit_date' => now()->toDateString(),
            'location_type' => 'home',
            'performed_by_user_id' => $midwife->id,
            'danger_signs' => $signs,
            'baby_checkup' => ['feeding_type' => 'exclusive_breastfeeding', 'respiratory_rate' => 62],
        ], $midwife);
        $this->assertTrue($fast->has_alerts);

        $ok = app(VisitService::class)->record([
            'visit_type' => 'baby_checkup',
            'mother_id' => $mother->id,
            'baby_id' => $baby->id,
            'visit_date' => now()->subDay()->toDateString() < $baby->birth_date->toDateString() ? $baby->birth_date->toDateString() : now()->toDateString(),
            'location_type' => 'outreach',
            'facility_id' => $mother->facility_id,
            'performed_by_user_id' => $midwife->id,
            'danger_signs' => $signs,
            'baby_checkup' => ['feeding_type' => 'exclusive_breastfeeding', 'temperature_c' => 36.8, 'respiratory_rate' => 48],
        ], $midwife);
        $this->assertFalse($ok->has_alerts);
    }

    public function test_positive_restricted_result_notifies_supervisor_without_naming_the_test(): void
    {
        Notification::fake();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $supervisor = $this->supervisorAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 010']);
        $hiv = LabTestType::query()->where('code', 'hiv_test')->firstOrFail();

        app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
            'lab_results' => [['lab_test_type_id' => $hiv->id, 'result_value' => 'positive']],
        ]), $midwife);

        Notification::assertSentTo($supervisor, RestrictedResultFollowUpNotification::class, function (RestrictedResultFollowUpNotification $notification) use ($mother) {
            $payload = $notification->toArray($mother);
            $this->assertStringContainsString($mother->mother_number, $payload['message']);
            $this->assertStringNotContainsString('HIV', $payload['message']);

            return true;
        });
    }

    public function test_baby_checkup_with_weight_creates_growth_and_updates_feeding_type(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 011']);
        $baby = $this->recordDelivery($midwife, $mother)->babies()->first();

        $visit = app(VisitService::class)->record([
            'visit_type' => 'baby_checkup',
            'mother_id' => $mother->id,
            'baby_id' => $baby->id,
            'visit_date' => now()->toDateString(),
            'location_type' => 'home',
            'performed_by_user_id' => $midwife->id,
            'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::Newborn),
            'baby_checkup' => ['feeding_type' => 'exclusive_breastfeeding'],
            'growth' => ['weight_kg' => 3.4],
        ], $midwife);

        $this->assertSame($visit->id, $baby->growthMeasurements()->latest('id')->first()->visit_id);
        $this->assertSame('exclusive_breastfeeding', $baby->fresh()->current_feeding_type->value);
    }

    public function test_detail_rows_created_with_a_visit_receive_uuids(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 012']);

        $visit = app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
            'fetal_observations' => [['fetus_number' => 1, 'heart_rate_bpm' => 140]],
        ]), $midwife);

        $this->assertNotEmpty($visit->ancDetail->uuid);
        $this->assertNotEmpty($visit->ancDetail->fetalObservations->first()->uuid);
        $this->assertNotEmpty($visit->dangerSigns->first()->uuid);
    }

    public function test_second_visit_same_subject_and_date_is_flagged_and_supervisor_can_mark_reviewed(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $supervisor = $this->supervisorAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 013']);

        app(VisitService::class)->record($this->ancPayload($mother, $midwife), $midwife);
        $second = app(VisitService::class)->record($this->ancPayload($mother, $midwife), $midwife);
        $this->assertTrue($second->is_possible_duplicate);

        $reviewed = app(VisitService::class)->markDuplicateReviewed($second, $supervisor);
        $this->assertSame($supervisor->id, $reviewed->duplicate_reviewed_by);
        $this->assertNotNull($reviewed->duplicate_reviewed_at);
        $this->assertTrue(AuditLog::query()->where('auditable_type', 'visit')->where('auditable_id', $second->id)->exists());
    }

    public function test_sick_mother_uses_pregnancy_or_postnatal_state_on_the_visit_date(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 014']);

        $ancSick = app(VisitService::class)->record([
            'visit_type' => 'sick_mother',
            'mother_id' => $mother->id,
            'visit_date' => now()->toDateString(),
            'location_type' => 'home',
            'performed_by_user_id' => $midwife->id,
            'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::Pregnancy),
            'anc' => ['bp_systolic' => 118, 'bp_diastolic' => 76],
        ], $midwife);
        $this->assertNotNull($ancSick->ancDetail);
        $this->assertNull($ancSick->pncDetail);

        $delivered = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 710 015', 'confirm_not_duplicate' => true, 'first_name' => 'Nyibol']);
        $this->recordDelivery($midwife, $delivered);
        $pncSick = app(VisitService::class)->record([
            'visit_type' => 'sick_mother',
            'mother_id' => $delivered->id,
            'visit_date' => now()->toDateString(),
            'location_type' => 'home',
            'performed_by_user_id' => $midwife->id,
            'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::PostnatalMother),
            'pnc' => ['bp_systolic' => 116, 'bp_diastolic' => 74],
        ], $midwife);
        $this->assertNotNull($pncSick->pncDetail);
        $this->assertNull($pncSick->ancDetail);
    }
}
