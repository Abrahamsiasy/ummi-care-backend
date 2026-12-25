<?php

namespace Tests\Feature\Staff;

use App\Enums\AreaLevel;
use App\Enums\RoleName;
use App\Models\Area;
use App\Models\StaffAssignment;
use App\Models\User;
use App\Services\Access\ScopeResolver;
use App\Services\StaffAssignmentService;
use Illuminate\Support\Facades\Cache;

class StaffScopeTest extends StaffTestCase
{
    public function test_midwife_cannot_get_a_second_active_primary_clinic(): void
    {
        $staff = $this->makeStaff(RoleName::Midwife, [], $this->clinic());

        $this->expectExceptionMessage(__('staff.assignment_second_primary'));
        app(StaffAssignmentService::class)->assign($staff, [
            'facility_id' => $this->clinic()->id,
            'is_primary' => true,
        ]);
    }

    public function test_ending_an_assignment_keeps_the_row_with_an_end_date(): void
    {
        $staff = $this->makeStaff(RoleName::Midwife, [], $this->clinic());
        $assignment = $staff->activeAssignments()->first();

        app(StaffAssignmentService::class)->end($assignment);

        $this->assertNotNull($assignment->fresh()->end_date);
        $this->assertTrue(StaffAssignment::query()->whereKey($assignment->id)->exists());
    }

    public function test_scope_resolver_facility_ids_for_roles_and_county_supervisor(): void
    {
        $state = Area::factory()->create(['level' => AreaLevel::State, 'name' => 'State A']);
        $county = Area::factory()->county($state)->create(['name' => 'County A']);
        $payam = Area::factory()->create(['parent_id' => $county->id, 'level' => AreaLevel::Payam, 'name' => 'Payam A']);
        $boma = Area::factory()->create(['parent_id' => $payam->id, 'level' => AreaLevel::Boma, 'name' => 'Boma A']);
        $clinic = $this->clinic($boma);
        $other = $this->clinic();

        $admin = $this->admin();
        $lead = $this->userWithRole(RoleName::ClinicalLead);
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $clinicSupervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $countySupervisor = $this->makeStaff(RoleName::Supervisor);
        app(StaffAssignmentService::class)->assign($countySupervisor, ['area_id' => $county->id]);

        $scope = app(ScopeResolver::class);
        $this->assertNull($scope->facilityIdsFor($admin));
        $this->assertNull($scope->facilityIdsFor($lead));
        $this->assertSame([$clinic->id], $scope->facilityIdsFor($midwife));
        $this->assertSame([$clinic->id], $scope->facilityIdsFor($clinicSupervisor));
        $this->assertContains($clinic->id, $scope->facilityIdsFor($countySupervisor));
        $this->assertNotContains($other->id, $scope->facilityIdsFor($countySupervisor));
    }

    public function test_mother_scope_type_by_role(): void
    {
        $scope = app(ScopeResolver::class);
        $this->assertSame('assigned', $scope->motherScopeType($this->makeStaff(RoleName::Midwife, [], $this->clinic())));
        $this->assertSame('facilities', $scope->motherScopeType($this->makeStaff(RoleName::Supervisor, [], $this->clinic())));
        $this->assertSame('facilities', $scope->motherScopeType($this->makeStaff(RoleName::DataClerk, [], $this->clinic())));
        $this->assertSame('all', $scope->motherScopeType($this->admin()));
        $this->assertSame('all', $scope->motherScopeType($this->userWithRole(RoleName::ClinicalLead)));
        $this->assertSame('none', $scope->motherScopeType($this->userWithRole(RoleName::PartnerViewer)));
    }

    public function test_supervisor_staff_list_shows_only_staff_inside_their_areas(): void
    {
        $clinic = $this->clinic();
        $other = $this->clinic();
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $inside = $this->makeStaff(RoleName::Midwife, ['name' => 'Inside Midwife'], $clinic);
        $outside = $this->makeStaff(RoleName::Midwife, ['name' => 'Outside Midwife'], $other);
        $inside->staffProfile->update(['first_name' => 'Inside', 'last_name' => 'Midwife']);
        $outside->staffProfile->update(['first_name' => 'Outside', 'last_name' => 'Midwife']);

        $this->actingAs($supervisor)
            ->get(route('staff.index'))
            ->assertSee('Inside Midwife')
            ->assertDontSee('Outside Midwife');
    }

    public function test_changing_an_assignment_clears_the_scope_cache(): void
    {
        $clinic = $this->clinic();
        $staff = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $scope = app(ScopeResolver::class);
        $this->assertSame([$clinic->id], $scope->facilityIdsFor($staff));
        $this->assertTrue(Cache::has('scope.facilities.'.$staff->id));

        app(StaffAssignmentService::class)->assign($staff, [
            'facility_id' => $this->clinic()->id,
            'is_primary' => false,
        ]);

        $this->assertFalse(Cache::has('scope.facilities.'.$staff->id));
        $this->assertCount(2, $scope->facilityIdsFor($staff));
    }

    private function userWithRole(RoleName $role)
    {
        return User::factory()->role($role)->create();
    }
}
