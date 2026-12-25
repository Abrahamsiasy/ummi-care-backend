<?php

namespace Tests\Feature\Staff;

use App\Enums\ComplianceStatus;
use App\Enums\DocumentVerificationStatus;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\StaffDocument;
use App\Models\StaffDocumentType;
use App\Services\LicenceGate;
use App\Services\Settings;
use App\Services\StaffDocumentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StaffDocumentsTest extends StaffTestCase
{
    public function test_licence_upload_fails_when_required_fields_are_missing(): void
    {
        Storage::fake('private');
        $admin = $this->admin();
        $staff = $this->makeStaff(RoleName::Midwife, [], $this->clinic());
        $type = StaffDocumentType::factory()->create([
            'requires_number' => true,
            'requires_issuer' => true,
            'requires_expiry_date' => true,
        ]);

        $this->actingAs($admin)->post(route('staff.documents.store', $staff), [
            'staff_document_type_id' => $type->id,
            'file' => UploadedFile::fake()->create('licence.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors(['document_number', 'issuing_body', 'expiry_date']);
    }

    public function test_expiry_date_before_issue_date_fails(): void
    {
        Storage::fake('private');
        $admin = $this->admin();
        $staff = $this->makeStaff(RoleName::Midwife, [], $this->clinic());
        $type = StaffDocumentType::factory()->create([
            'requires_issue_date' => true,
            'requires_expiry_date' => true,
        ]);

        $this->actingAs($admin)->post(route('staff.documents.store', $staff), [
            'staff_document_type_id' => $type->id,
            'issue_date' => '2026-06-01',
            'expiry_date' => '2026-05-01',
            'file' => UploadedFile::fake()->create('licence.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('expiry_date');
    }

    public function test_large_or_docx_file_is_rejected(): void
    {
        Storage::fake('private');
        $admin = $this->admin();
        $staff = $this->makeStaff(RoleName::Midwife, [], $this->clinic());
        $type = StaffDocumentType::factory()->create();

        $this->actingAs($admin)->post(route('staff.documents.store', $staff), [
            'staff_document_type_id' => $type->id,
            'file' => UploadedFile::fake()->create('big.pdf', 12288, 'application/pdf'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($admin)->post(route('staff.documents.store', $staff), [
            'staff_document_type_id' => $type->id,
            'file' => UploadedFile::fake()->create('notes.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertSessionHasErrors('file');
    }

    public function test_document_number_is_encrypted_and_lists_show_only_last_four(): void
    {
        Storage::fake('private');
        $admin = $this->admin();
        $staff = $this->makeStaff(RoleName::Midwife, [], $this->clinic());
        $type = StaffDocumentType::query()->where('code', 'national_id')->firstOrFail();

        $this->actingAs($admin)->post(route('staff.documents.store', $staff), [
            'staff_document_type_id' => $type->id,
            'document_number' => 'ABC12345',
            'file' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $raw = DB::table('staff_documents')->value('document_number');
        $this->assertNotSame('ABC12345', $raw);
        $this->assertSame('2345', StaffDocument::query()->first()->document_number_last4);

        $this->actingAs($admin)
            ->get(route('staff.show', [$staff, 'tab' => 'documents']))
            ->assertSee('2345')
            ->assertDontSee('ABC12345');
    }

    public function test_supervisor_can_verify_in_scope_but_not_outside_or_own(): void
    {
        Storage::fake('private');
        $clinic = $this->clinic();
        $other = $this->clinic();
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $inScope = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $outScope = $this->makeStaff(RoleName::Midwife, [], $other);
        $type = StaffDocumentType::factory()->create();

        $own = StaffDocument::factory()->create([
            'staff_profile_id' => $supervisor->staffProfile->id,
            'staff_document_type_id' => $type->id,
        ]);
        $inside = StaffDocument::factory()->create([
            'staff_profile_id' => $inScope->staffProfile->id,
            'staff_document_type_id' => $type->id,
        ]);
        $outside = StaffDocument::factory()->create([
            'staff_profile_id' => $outScope->staffProfile->id,
            'staff_document_type_id' => $type->id,
        ]);

        $this->actingAs($supervisor)->post(route('staff.documents.verify', $inside))->assertRedirect();
        $this->assertSame(DocumentVerificationStatus::Verified, $inside->fresh()->verification_status);
        $this->actingAs($supervisor)->post(route('staff.documents.verify', $outside))->assertForbidden();
        $this->actingAs($supervisor)->post(route('staff.documents.verify', $own))->assertForbidden();
    }

    public function test_expiry_job_marks_past_expiry_document_expired(): void
    {
        $staff = $this->makeStaff(RoleName::Midwife, [], $this->clinic());
        $document = StaffDocument::factory()->create([
            'staff_profile_id' => $staff->staffProfile->id,
            'staff_document_type_id' => StaffDocumentType::query()->where('code', 'professional_licence')->value('id'),
            'verification_status' => DocumentVerificationStatus::Verified,
            'expiry_date' => now()->subDay()->toDateString(),
        ]);

        app(StaffDocumentService::class)->checkExpiry();

        $this->assertSame(DocumentVerificationStatus::Expired, $document->fresh()->verification_status);
    }

    public function test_licence_expiring_in_thirty_days_notifies_once(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $midwife = $this->makeStaff(RoleName::Midwife, ['email' => 'mw@example.com'], $clinic);
        StaffDocument::factory()->create([
            'staff_profile_id' => $midwife->staffProfile->id,
            'staff_document_type_id' => StaffDocumentType::query()->where('code', 'professional_licence')->value('id'),
            'verification_status' => DocumentVerificationStatus::Verified,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ]);

        app(StaffDocumentService::class)->checkExpiry();
        $this->assertSame(1, $midwife->fresh()->notifications()->count());
        $this->assertSame(1, $admin->fresh()->notifications()->count());
        $this->assertSame(1, $supervisor->fresh()->notifications()->count());

        app(StaffDocumentService::class)->checkExpiry();
        $this->assertSame(1, $midwife->fresh()->notifications()->count());
        $this->assertSame(1, $admin->fresh()->notifications()->count());
        $this->assertSame(1, $supervisor->fresh()->notifications()->count());
    }

    public function test_compliance_status_covers_missing_pending_expired_and_complete(): void
    {
        $staff = $this->makeStaff(RoleName::Midwife, [], $this->clinic());
        $service = app(StaffDocumentService::class);
        $this->assertSame(ComplianceStatus::Missing, $service->complianceFor($staff->staffProfile));

        $typeId = StaffDocumentType::query()->where('code', 'professional_licence')->value('id');
        $pending = StaffDocument::factory()->create([
            'staff_profile_id' => $staff->staffProfile->id,
            'staff_document_type_id' => $typeId,
            'verification_status' => DocumentVerificationStatus::Pending,
            'expiry_date' => now()->addYear()->toDateString(),
        ]);
        $this->assertSame(ComplianceStatus::Pending, $service->complianceFor($staff->staffProfile->fresh()));

        $pending->update([
            'verification_status' => DocumentVerificationStatus::Expired,
            'expiry_date' => now()->subDay()->toDateString(),
        ]);
        $this->assertSame(ComplianceStatus::Expired, $service->complianceFor($staff->staffProfile->fresh()));

        StaffDocument::factory()->create([
            'staff_profile_id' => $staff->staffProfile->id,
            'staff_document_type_id' => $typeId,
            'verification_status' => DocumentVerificationStatus::Verified,
            'expiry_date' => now()->addYear()->toDateString(),
        ]);
        $this->assertSame(ComplianceStatus::Complete, $service->complianceFor($staff->staffProfile->fresh()));
    }

    public function test_downloading_a_document_writes_a_viewed_audit_row(): void
    {
        Storage::fake('private');
        Storage::disk('private')->put('staff-documents/sample.pdf', 'pdf');
        $admin = $this->admin();
        $staff = $this->makeStaff(RoleName::Midwife, [], $this->clinic());
        $document = StaffDocument::factory()->create([
            'staff_profile_id' => $staff->staffProfile->id,
            'file_path' => 'staff-documents/sample.pdf',
        ]);

        $this->actingAs($admin)->get(route('staff.documents.download', $document))->assertOk();
        $this->assertTrue(AuditLog::query()->where('action', 'viewed')->where('auditable_id', $document->id)->exists());
    }

    public function test_invalid_licence_visit_rule_and_supervisor_notification(): void
    {
        $clinic = $this->clinic();
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $gate = app(LicenceGate::class);

        Settings::set('staff.block_on_invalid_licence', false);
        $this->assertTrue($gate->canRecordVisit($midwife));
        app(StaffDocumentService::class)->notifyIfLicenceInvalid($midwife->staffProfile);
        $this->assertGreaterThan(0, $supervisor->fresh()->notifications()->count());

        Settings::set('staff.block_on_invalid_licence', true);
        $this->expectExceptionMessage(__('staff.licence_blocks_visits'));
        $gate->assertCanRecordVisit($midwife);
    }

    public function test_staff_cannot_self_upload_when_setting_is_false(): void
    {
        Storage::fake('private');
        Settings::set('staff.allow_self_upload', false);
        $staff = $this->makeStaff(RoleName::Midwife, [], $this->clinic());
        $type = StaffDocumentType::factory()->create();

        $this->actingAs($staff)->post(route('profile.documents.store'), [
            'staff_document_type_id' => $type->id,
            'file' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf'),
        ])->assertForbidden();
    }
}
