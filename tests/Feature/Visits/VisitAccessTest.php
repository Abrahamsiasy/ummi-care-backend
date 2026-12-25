<?php

namespace Tests\Feature\Visits;

use App\Enums\RoleName;
use App\Enums\ScheduleItemStatus;
use App\Exceptions\DomainException;
use App\Models\User;
use App\Models\Visit;
use App\Services\Mothers\MotherAssignmentService;
use App\Services\VisitService;

class VisitAccessTest extends VisitTestCase
{
    public function test_recorder_can_edit_within_48_hours_and_after_that_only_amend_locked_with_a_reason(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $supervisor = $this->supervisorAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 730 001']);
        $visit = app(VisitService::class)->record($this->ancPayload($mother, $midwife), $midwife);

        $updated = app(VisitService::class)->update($visit, $this->ancPayload($mother, $midwife, [
            'anc' => ['bp_systolic' => 118, 'bp_diastolic' => 76],
        ]), $midwife);
        $this->assertSame(118, $updated->ancDetail->bp_systolic);

        $visit->forceFill(['created_at' => now()->subHours(49)])->save();
        $visit = $visit->fresh();

        try {
            app(VisitService::class)->update($visit, $this->ancPayload($mother, $midwife), $midwife);
            $this->fail('The recorder should not edit a locked visit');
        } catch (DomainException $e) {
            $this->assertSame(__('visits.locked'), $e->getMessage());
        }

        try {
            app(VisitService::class)->update($visit, $this->ancPayload($mother, $supervisor), $supervisor);
            $this->fail('A locked edit needs an amendment reason');
        } catch (DomainException $e) {
            $this->assertSame(__('visits.amendment_reason_required'), $e->getMessage());
        }

        $amended = app(VisitService::class)->update($visit, $this->ancPayload($mother, $supervisor, [
            'amendment_reason' => 'Corrected blood pressure',
            'anc' => ['bp_systolic' => 122, 'bp_diastolic' => 78],
        ]), $supervisor);
        $this->assertSame('Corrected blood pressure', $amended->amendment_reason);
        $this->assertSame($supervisor->id, $amended->amended_by);
    }

    public function test_deleting_a_visit_puts_its_schedule_item_back_to_a_status_from_dates(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 730 002']);
        $this->generatePregnancySchedule($mother);
        $item = $this->dueAncItem($mother);
        $this->markDue($item);
        $visit = app(VisitService::class)->record($this->ancPayload($mother, $midwife, ['schedule_item_id' => $item->id]), $midwife);
        $this->assertSame(ScheduleItemStatus::Completed, $item->fresh()->status);

        app(VisitService::class)->delete($visit, 'Entered twice', $midwife);

        $this->assertTrue($item->fresh()->isOpen());
        $this->assertNull($item->fresh()->completed_visit_id);
    }

    public function test_midwife_scope_second_assigned_midwife_and_clinic_supervisor(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $otherClinicMidwife = $this->midwifeAt($clinic);
        $second = $this->midwifeAt($clinic);
        $supervisor = $this->supervisorAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 730 003']);
        $visit = app(VisitService::class)->record($this->ancPayload($mother, $midwife), $midwife);

        $this->assertFalse($otherClinicMidwife->can('view', $visit));
        try {
            app(VisitService::class)->record($this->ancPayload($mother, $otherClinicMidwife, [
                'visit_date' => now()->subDay()->toDateString(),
            ]), $otherClinicMidwife);
            $this->fail('An unassigned midwife should not record');
        } catch (DomainException $e) {
            $this->assertSame(403, $e->status);
        }

        app(MotherAssignmentService::class)->assign($mother, $second, $admin);
        $this->assertTrue($second->fresh()->can('view', $visit));
        $secondVisit = app(VisitService::class)->record($this->ancPayload($mother, $second), $second);
        $this->assertSame($second->id, $secondVisit->recorded_by);

        $this->assertTrue($supervisor->can('view', $visit));
        $supervisorVisit = app(VisitService::class)->record($this->ancPayload($mother, $supervisor), $supervisor);
        $this->assertSame($supervisor->id, $supervisorVisit->recorded_by);
    }

    public function test_each_role_has_one_allowed_and_one_denied_visit_action(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $lead = User::factory()->role(RoleName::ClinicalLead)->create();
        $supervisor = $this->supervisorAt($clinic);
        $midwife = $this->midwifeAt($clinic);
        $clerk = $this->makeStaff(RoleName::DataClerk, [], $clinic);
        $partner = User::factory()->role(RoleName::PartnerViewer)->create();
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 730 004']);
        $visit = app(VisitService::class)->record($this->ancPayload($mother, $midwife), $midwife);

        $this->assertTrue($admin->can('view', $visit));
        $this->assertFalse($admin->can('create', [Visit::class, $mother]));

        $this->assertTrue($lead->can('view', $visit));
        $this->assertFalse($lead->can('create', [Visit::class, $mother]));

        $this->assertTrue($supervisor->can('create', [Visit::class, $mother]));
        $this->assertTrue($supervisor->can('reviewDuplicate', $visit));

        $this->assertTrue($midwife->can('create', [Visit::class, $mother]));
        $this->assertFalse($midwife->can('reviewDuplicate', $visit));

        $this->assertTrue($clerk->can('create', [Visit::class, $mother]));
        $this->assertFalse($clerk->can('viewSensitive', $visit));

        $this->assertFalse($partner->can('viewAny', Visit::class));
        $this->assertFalse($partner->can('view', $visit));
    }
}
