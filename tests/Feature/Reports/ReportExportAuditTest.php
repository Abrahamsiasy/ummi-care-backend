<?php

namespace Tests\Feature\Reports;

use App\Enums\AuditAction;
use App\Enums\ReportExportStatus;
use App\Enums\RoleName;
use App\Jobs\GenerateReportExport;
use App\Models\AuditLog;
use App\Models\ReportExport;
use App\Services\ReportExportService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

class ReportExportAuditTest extends ReportTestCase
{
    public function test_exports_are_queued_scoped_expire_after_24_hours_and_write_an_exported_audit_row(): void
    {
        Storage::fake('private');
        Queue::fake();

        $admin = $this->admin();
        $clinicA = $this->clinic();
        $clinicB = $this->clinic();
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinicA);
        $this->motherAt($clinicA, $admin, ['first_name' => 'ClinicAMother']);
        $this->motherAt($clinicB, $admin, ['first_name' => 'ClinicBMother']);

        $this->actingAs($supervisor)
            ->post(route('reports.export', 'follow_up'), ['format' => 'csv'])
            ->assertRedirect(route('reports.exports.index'));

        Queue::assertPushed(GenerateReportExport::class);
        $this->assertTrue(AuditLog::query()->where('action', AuditAction::Exported)->exists());

        Queue::assertPushed(GenerateReportExport::class, function (GenerateReportExport $job) {
            (new GenerateReportExport($job->exportId))->handle(app(ReportExportService::class));

            return true;
        });

        $export = ReportExport::query()->where('user_id', $supervisor->id)->firstOrFail();
        $this->assertSame(ReportExportStatus::Ready, $export->status);
        $this->assertTrue($export->expires_at->greaterThan(now()->addHours(23)));
        $csv = Storage::disk('private')->get($export->file_path);
        $this->assertStringContainsString($clinicA->name, $csv);
        $this->assertStringNotContainsString($clinicB->name, $csv);

        $export->update(['expires_at' => now()->subMinute()]);
        $this->artisan('exports:expire')->assertSuccessful();
        $this->assertSame(ReportExportStatus::Expired, $export->fresh()->status);
        $this->actingAs($supervisor)->get(route('reports.exports.download', $export))->assertForbidden();
    }

    public function test_partner_export_contains_no_name_or_number(): void
    {
        Storage::fake('private');
        $admin = $this->admin();
        $clinic = $this->clinic();
        $partner = $this->partnerViewer($clinic);
        $this->motherAt($clinic, $admin, ['first_name' => 'HiddenMother', 'mother_number' => 'NUM-999']);

        $this->actingAs($partner)
            ->post(route('reports.partner'), ['format' => 'csv', 'month' => now()->format('Y-m')])
            ->assertRedirect(route('reports.exports.index'));

        $export = ReportExport::query()->where('user_id', $partner->id)->firstOrFail();
        $this->assertSame(ReportExportStatus::Ready, $export->fresh()->status);
        $csv = Storage::disk('private')->get($export->fresh()->file_path);
        $this->assertStringNotContainsString('HiddenMother', $csv);
        $this->assertStringNotContainsString('NUM-999', $csv);
    }

    public function test_audit_viewer_filters_and_has_no_edit_or_delete_route(): void
    {
        $admin = $this->admin();
        $other = $this->makeStaff(RoleName::Admin);
        $clinic = $this->clinic();
        $mother = $this->motherAt($clinic, $admin);

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => AuditAction::Viewed,
            'auditable_type' => 'mother',
            'auditable_id' => $mother->id,
            'channel' => 'web',
            'created_at' => now(),
        ]);
        AuditLog::query()->create([
            'user_id' => $other->id,
            'action' => AuditAction::Updated,
            'auditable_type' => 'baby',
            'auditable_id' => 99,
            'channel' => 'api',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('audit.index', [
                'user_id' => $admin->id,
                'action' => 'viewed',
                'record_type' => 'mother',
                'record_id' => $mother->id,
                'channel' => 'web',
            ]))
            ->assertOk()
            ->assertSee('mother')
            ->assertDontSee('>baby<', false);

        $this->actingAs($admin)->put('/audit/1')->assertNotFound();
        $this->actingAs($admin)->delete('/audit/1')->assertNotFound();
        $this->actingAs($this->makeStaff(RoleName::Supervisor, [], $clinic))->get(route('audit.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('mothers.show', [$mother, 'tab' => 'activity']))
            ->assertOk()
            ->assertSee('/audit?record_type=mother&amp;record_id='.$mother->id, false);
    }

    public function test_report_and_audit_policies_allow_and_deny_by_role(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $lead = $this->makeStaff(RoleName::ClinicalLead);
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $clerk = $this->makeStaff(RoleName::DataClerk, [], $clinic);
        $partner = $this->partnerViewer($clinic);

        $this->actingAs($admin)->get(route('reports.index'))->assertOk();
        $this->actingAs($admin)->get(route('audit.index'))->assertOk();
        $this->actingAs($lead)->get(route('reports.index'))->assertOk();
        $this->actingAs($lead)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($supervisor)->get(route('reports.index'))->assertOk();
        $this->actingAs($supervisor)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($midwife)->get(route('dashboard'))->assertOk();
        $this->actingAs($midwife)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($clerk)->get(route('dashboard'))->assertOk();
        $this->actingAs($clerk)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($partner)->get(route('reports.index'))->assertOk();
        $this->actingAs($partner)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($partner)->get(route('reports.show', 'follow_up'))->assertForbidden();
    }
}
