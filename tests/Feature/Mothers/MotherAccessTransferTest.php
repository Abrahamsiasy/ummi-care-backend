<?php

namespace Tests\Feature\Mothers;

use App\Enums\AreaLevel;
use App\Enums\AuditAction;
use App\Enums\ConsentType;
use App\Enums\MotherStatus;
use App\Enums\PregnancyStatus;
use App\Enums\RoleName;
use App\Enums\UnassignReason;
use App\Exceptions\DomainException;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\ConditionType;
use App\Models\HealthCondition;
use App\Models\Mother;
use App\Models\User;
use App\Services\Access\ScopeResolver;
use App\Services\Mothers\ConsentService;
use App\Services\Mothers\HealthRecordService;
use App\Services\Mothers\MotherAnonymiser;
use App\Services\Mothers\MotherAssignmentService;
use App\Services\Mothers\MotherRegistrationService;
use App\Services\Mothers\TransferService;
use App\Services\StaffAssignmentService;
use App\Services\StaffService;
use Illuminate\Support\Facades\Cache;

class MotherAccessTransferTest extends MotherTestCase
{
    public function test_two_registrations_at_the_same_clinic_get_different_numbers(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $one = $this->registerMother($admin, $clinic, ['phone' => '0912 100 001']);
        $two = $this->registerMother($admin, $clinic, ['first_name' => 'Two', 'phone' => '0912 100 002']);

        $this->assertNotSame($one->mother_number, $two->mother_number);
        $this->assertNotNull($one->mother_number);
        $this->assertNotNull($two->mother_number);
    }

    public function test_offline_record_has_no_number_until_sync_and_then_never_changes(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['offline' => true, 'phone' => '0912 100 003']);
        $this->assertNull($mother->mother_number);

        $number = app(MotherRegistrationService::class)->assignNumberOnSync($mother);
        $this->assertNotNull($number);
        $this->assertSame($number, app(MotherRegistrationService::class)->assignNumberOnSync($mother->fresh()));
    }

    public function test_transfer_inside_changes_clinic_and_midwife_outside_sets_transferred_out(): void
    {
        $clinic = $this->clinic();
        $other = $this->clinic();
        $admin = $this->admin();
        $from = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $to = $this->makeStaff(RoleName::Midwife, [], $other);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $from->id, 'phone' => '0912 100 004']);

        $transfer = app(TransferService::class)->transfer($mother, [
            'to_facility_id' => $other->id,
            'to_midwife_id' => $to->id,
            'reason' => 'Moved',
        ], $admin);
        $mother->refresh();
        $this->assertSame($other->id, $mother->facility_id);
        $this->assertSame($to->id, $mother->primary_midwife_id);
        $this->assertNotNull($transfer->id);
        $this->assertTrue($mother->midwifeAssignments()->where('unassign_reason', UnassignReason::Transferred)->exists());

        $outside = $this->registerMother($admin, $clinic, ['first_name' => 'Out', 'phone' => '0912 100 005', 'primary_midwife_id' => $from->id]);
        app(TransferService::class)->transfer($outside, [
            'to_outside_name' => 'Juba Hospital',
            'reason' => 'Referred',
        ], $admin);
        $outside->refresh();
        $this->assertSame(MotherStatus::TransferredOut, $outside->status);
        $this->assertSame(PregnancyStatus::TransferredOut, $outside->pregnancies()->first()->status);
    }

    public function test_visibility_by_role_and_assignment(): void
    {
        $state = Area::factory()->create(['level' => AreaLevel::State, 'name' => 'State V']);
        $county = Area::factory()->county($state)->create(['name' => 'County V']);
        $boma = Area::factory()->create(['parent_id' => $county->id, 'level' => AreaLevel::Boma, 'name' => 'Boma V']);
        $clinic = $this->clinic($boma);
        $otherClinic = $this->clinic();
        $admin = $this->admin();
        $lead = User::factory()->role(RoleName::ClinicalLead)->create();
        $owner = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $peer = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $clinicSupervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $areaSupervisor = $this->makeStaff(RoleName::Supervisor);
        app(StaffAssignmentService::class)->assign($areaSupervisor, ['area_id' => $county->id]);
        $partner = User::factory()->role(RoleName::PartnerViewer)->create();

        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $owner->id, 'phone' => '0912 100 006']);
        $this->registerMother($admin, $otherClinic, ['first_name' => 'Far', 'phone' => '0912 100 007']);

        $this->assertTrue(Mother::query()->visibleTo($owner)->whereKey($mother->id)->exists());
        $this->assertFalse(Mother::query()->visibleTo($peer)->whereKey($mother->id)->exists());
        $this->assertTrue(Mother::query()->visibleTo($clinicSupervisor)->whereKey($mother->id)->exists());
        $this->assertTrue(Mother::query()->visibleTo($areaSupervisor)->whereKey($mother->id)->exists());
        $this->assertSame(2, Mother::query()->visibleTo($admin)->count());
        $this->assertSame(2, Mother::query()->visibleTo($lead)->count());
        $this->assertSame(0, Mother::query()->visibleTo($partner)->count());
    }

    public function test_mother_assigned_to_two_midwives_appears_in_both_lists_until_one_assignment_ends(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $one = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $two = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $one->id, 'phone' => '0912 100 008']);
        app(MotherAssignmentService::class)->assign($mother, $two, $admin, false);

        $this->assertTrue(Mother::query()->visibleTo($one)->whereKey($mother->id)->exists());
        $this->assertTrue(Mother::query()->visibleTo($two)->whereKey($mother->id)->exists());

        $row = $mother->activeMidwifeAssignments()->where('midwife_id', $two->id)->first();
        app(MotherAssignmentService::class)->end($row, $admin, UnassignReason::CoverEnded);
        $this->assertFalse(Mother::query()->visibleTo($two)->whereKey($mother->id)->exists());
        $this->assertNotNull($row->fresh()->unassigned_at);
    }

    public function test_opening_a_mother_as_unassigned_midwife_returns_403_and_writes_no_viewed_row(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $owner = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $peer = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $owner->id, 'phone' => '0912 100 009']);

        $this->actingAs($peer)->get(route('mothers.show', $mother))->assertForbidden();
        $this->assertSame(0, AuditLog::query()->where('action', AuditAction::Viewed)->where('auditable_id', $mother->id)->count());
    }

    public function test_exactly_one_active_primary_and_changing_primary_updates_mother(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $one = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $two = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $one->id, 'phone' => '0912 100 010']);
        $primary = $mother->activeMidwifeAssignments()->where('is_primary', true)->first();

        try {
            app(MotherAssignmentService::class)->end($primary, $admin, UnassignReason::Other);
            $this->fail('Ending primary without replacement should fail');
        } catch (DomainException $e) {
            $this->assertSame(__('mothers.primary_required'), $e->getMessage());
        }

        app(MotherAssignmentService::class)->changePrimary($mother, $two, $admin, true);
        $this->assertSame($two->id, $mother->fresh()->primary_midwife_id);
        $this->assertSame(1, $mother->activeMidwifeAssignments()->where('is_primary', true)->count());
    }

    public function test_adding_or_ending_an_assignment_writes_audit_and_clears_scope_cache(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $one = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $two = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $one->id, 'phone' => '0912 100 011']);

        app(ScopeResolver::class)->facilityIdsFor($two);
        $this->assertTrue(Cache::has('scope.facilities.'.$two->id));
        $before = AuditLog::query()->count();
        app(MotherAssignmentService::class)->assign($mother, $two, $admin, false);
        $this->assertGreaterThan($before, AuditLog::query()->count());
        $this->assertFalse(Cache::has('scope.facilities.'.$two->id));
    }

    public function test_withdrawing_data_storage_makes_record_read_only_and_anonymise_needs_two_users(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $lead = User::factory()->role(RoleName::ClinicalLead)->create();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 100 012']);
        $this->actingAs($admin);
        $hiv = ConditionType::query()->where('code', 'hiv')->firstOrFail();
        app(HealthRecordService::class)->addCondition($mother, ['condition_type_id' => $hiv->id]);

        app(ConsentService::class)->withdraw($mother, ConsentType::DataStorage, 'Changed mind', $admin);
        $mother->refresh();
        $this->assertTrue($mother->isReadOnly());
        $this->assertSame(MotherStatus::Inactive, $mother->status);

        try {
            app(HealthRecordService::class)->addCondition($mother, ['condition_type_id' => $hiv->id]);
            $this->fail('Read-only record should reject health data');
        } catch (DomainException $e) {
            $this->assertTrue(true);
        }

        $cleared = app(MotherAnonymiser::class)->anonymise($mother, $admin, $lead);
        $this->assertSame('Withdrawn', $cleared->first_name);
        $this->assertNull($cleared->phone);
        $this->assertSame(1, HealthCondition::query()->where('subject_id', $mother->id)->count());
    }

    public function test_opening_a_mother_record_writes_a_viewed_audit_row(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 100 013']);

        $this->actingAs($admin)->get(route('mothers.show', $mother))->assertOk();
        $this->assertTrue(AuditLog::query()->where('action', AuditAction::Viewed)->where('auditable_type', 'mother')->where('auditable_id', $mother->id)->exists());
    }

    public function test_primary_midwife_cannot_be_deactivated_until_mothers_get_a_new_primary(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $replacement = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 100 014']);

        try {
            app(StaffService::class)->deactivate($midwife, $admin, 'Left');
            $this->fail('Expected deactivate to fail');
        } catch (DomainException $e) {
            $this->assertSame(__('mothers.cannot_deactivate_primary'), $e->getMessage());
        }

        app(StaffService::class)->deactivate($midwife, $admin, 'Left', $replacement);
        $this->assertSame('inactive', $midwife->fresh()->status->value);
    }
}
