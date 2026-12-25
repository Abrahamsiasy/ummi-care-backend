<?php

namespace Tests\Feature\Reports;

use App\Enums\ReportKey;
use App\Enums\RoleName;
use App\Enums\ScheduleItemStatus;
use App\Models\ConditionType;
use App\Models\HealthCondition;
use App\Models\ScheduleItem;
use App\Services\Mothers\MotherAssignmentService;
use App\Services\ReportQueryService;
use App\Support\DashboardFilters;

class ReportAcceptanceTest extends ReportTestCase
{
    public function test_follow_up_report_counts_a_mother_under_both_midwives_and_once_in_the_clinic_total(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $one = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $two = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $one->staffProfile->update(['last_name' => 'Nakato']);
        $two->staffProfile->update(['last_name' => 'Achieng']);
        $one = $one->fresh(['staffProfile']);
        $two = $two->fresh(['staffProfile']);
        $mother = $this->motherAt($clinic, $admin);
        $this->assign($mother, $one, $admin);
        app(MotherAssignmentService::class)->assign($mother, $two, $admin, false);

        ScheduleItem::factory()->create([
            'mother_id' => $mother->id,
            'subject_id' => $mother->id,
            'status' => ScheduleItemStatus::Due,
        ]);

        $report = app(ReportQueryService::class)->run($supervisor, ReportKey::FollowUp, DashboardFilters::fromRequest(request()));
        $clinicRows = collect($report['rows'])->where(__('reports.group'), __('reports.clinic'));
        $midwifeRows = collect($report['rows'])->where(__('reports.group'), __('reports.midwife'));

        $this->assertSame(1, $clinicRows->sum(__('reports.registered')));
        $this->assertCount(2, $midwifeRows);
        $this->assertSame(1, $midwifeRows->firstWhere(__('reports.name'), $one->displayName())[__('reports.registered')]);
        $this->assertSame(1, $midwifeRows->firstWhere(__('reports.name'), $two->displayName())[__('reports.registered')]);
    }

    public function test_partner_sees_aggregates_for_their_areas_with_small_number_suppression_and_no_names(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $other = $this->clinic();
        $partner = $this->partnerViewer($clinic);

        $inArea = $this->motherAt($clinic, $admin, ['first_name' => 'SecretName', 'mother_number' => 'CLN-SECRET']);
        $this->motherAt($other, $admin, ['first_name' => 'OtherArea']);
        $this->motherAt($clinic, $admin);
        $this->motherAt($clinic, $admin);

        $this->actingAs($partner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<5')
            ->assertDontSee('SecretName')
            ->assertDontSee('CLN-SECRET')
            ->assertDontSee('OtherArea');

        $this->actingAs($partner)->get(route('mothers.show', $inArea))->assertForbidden();
        $this->actingAs($partner)->get(route('reports.show', 'anc_coverage'))->assertOk()->assertDontSee('SecretName');
        $this->actingAs($partner)->get(route('reports.show', 'follow_up'))->assertForbidden();
    }

    public function test_restricted_counts_are_hidden_without_health_view_sensitive(): void
    {
        $admin = $this->admin();
        $lead = $this->makeStaff(RoleName::ClinicalLead);
        $clinic = $this->clinic();
        $mother = $this->motherAt($clinic, $admin);
        $hiv = ConditionType::query()->where('code', 'hiv')->firstOrFail();
        HealthCondition::factory()->create([
            'subject_type' => 'mother',
            'subject_id' => $mother->id,
            'condition_type_id' => $hiv->id,
            'is_restricted' => true,
        ]);

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertDontSee(__('reports.kpi.restricted_conditions'));
        $this->actingAs($lead)->get(route('dashboard'))->assertOk()->assertSee(__('reports.kpi.restricted_conditions'));
        $this->actingAs($admin)->get(route('reports.show', 'risk_complications'))->assertOk()->assertDontSee(__('reports.restricted_conditions'));
        $this->actingAs($lead)->get(route('reports.show', 'risk_complications'))->assertOk()->assertSee(__('reports.restricted_conditions'));
    }
}
