<?php

namespace Tests\Feature\Reports;

use App\Enums\RoleName;
use App\Enums\ScheduleItemStatus;
use App\Models\Mother;
use App\Models\ScheduleItem;
use App\Services\DashboardKpiService;
use App\Support\DashboardFilters;

class DashboardScopeTest extends ReportTestCase
{
    public function test_supervisor_home_counts_only_mothers_at_her_clinics(): void
    {
        $admin = $this->admin();
        $clinicA = $this->clinic();
        $clinicB = $this->clinic();
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinicA);

        $inScope = $this->motherAt($clinicA, $admin, ['first_name' => 'InScope']);
        $outScope = $this->motherAt($clinicB, $admin, ['first_name' => 'OutScope']);
        $this->dueToday($inScope);
        $this->dueToday($outScope);

        $cards = app(DashboardKpiService::class)->compute($supervisor, DashboardFilters::fromRequest(request()));

        $this->assertSame(1, $cards['mothers_under_follow_up']);
        $this->assertSame(1, $cards['new_registrations']);

        $this->actingAs($supervisor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('InScope')
            ->assertDontSee('OutScope');
    }

    public function test_midwife_home_counts_only_assigned_mothers(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $other = $this->makeStaff(RoleName::Midwife, [], $clinic);

        $mine = $this->motherAt($clinic, $admin, ['first_name' => 'AssignedMum']);
        $theirs = $this->motherAt($clinic, $admin, ['first_name' => 'OtherMum']);
        $this->assign($mine, $midwife, $admin);
        $this->assign($theirs, $other, $admin);
        $this->dueToday($mine);
        $this->dueToday($theirs);

        $cards = app(DashboardKpiService::class)->compute($midwife, DashboardFilters::fromRequest(request()));
        $this->assertSame(1, $cards['mothers_under_follow_up']);

        $this->actingAs($midwife)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('AssignedMum')
            ->assertDontSee('OtherMum');
    }

    public function test_data_clerk_sees_home_without_reports_or_restricted_counts(): void
    {
        $clinic = $this->clinic();
        $clerk = $this->makeStaff(RoleName::DataClerk, [], $clinic);

        $this->actingAs($clerk)->get(route('dashboard'))->assertOk()->assertDontSee(__('reports.kpi.restricted_conditions'));
        $this->actingAs($clerk)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($clerk)->get(route('reports.exports.index'))->assertForbidden();
    }

    private function dueToday(Mother $mother): void
    {
        ScheduleItem::factory()->create([
            'mother_id' => $mother->id,
            'subject_id' => $mother->id,
            'status' => ScheduleItemStatus::Due,
            'window_start' => now()->toDateString(),
            'window_end' => now()->addDays(2)->toDateString(),
            'due_date' => now()->toDateString(),
        ]);
    }
}
