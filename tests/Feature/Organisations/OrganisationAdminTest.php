<?php

namespace Tests\Feature\Organisations;

use App\Enums\AuditAction;
use App\Enums\BillingPlan;
use App\Enums\FacilityStatus;
use App\Enums\MotherStatus;
use App\Enums\OrganisationStatus;
use App\Enums\OrganisationType;
use App\Enums\RoleName;
use App\Enums\SmsStatus;
use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\Mother;
use App\Models\Organisation;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganisationAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_create_update_and_delete_an_organisation(): void
    {
        $admin = User::factory()->role(RoleName::Admin)->create();

        $this->actingAs($admin)
            ->post(route('settings.organisations.store'), $this->payload())
            ->assertRedirect();

        $organisation = Organisation::query()->first();
        $this->assertNotNull($organisation);
        $this->assertSame('Sample Health NGO', $organisation->name);
        $this->assertTrue(AuditLog::query()->where('auditable_type', 'organisation')->where('action', AuditAction::Created)->exists());

        $this->actingAs($admin)
            ->put(route('settings.organisations.update', $organisation), $this->payload([
                'name' => 'Updated NGO',
                'status' => OrganisationStatus::Pilot->value,
            ]))
            ->assertRedirect(route('settings.organisations.show', $organisation));

        $this->assertSame('Updated NGO', $organisation->fresh()->name);
        $this->assertTrue(AuditLog::query()->where('auditable_type', 'organisation')->where('action', AuditAction::Updated)->exists());

        $this->actingAs($admin)
            ->get(route('settings.organisations.show', $organisation))
            ->assertOk()
            ->assertSee('Updated NGO');

        $this->actingAs($admin)
            ->delete(route('settings.organisations.destroy', $organisation))
            ->assertRedirect(route('settings.organisations.index'));

        $this->assertSame(0, Organisation::query()->count());
    }

    public function test_supervisor_and_midwife_cannot_see_organisations_prices_or_usage(): void
    {
        foreach ([RoleName::Supervisor, RoleName::Midwife] as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)->get(route('settings.organisations.index'))->assertForbidden();
            $this->actingAs($user)->get(route('settings.pricing.edit'))->assertForbidden();
            $this->actingAs($user)->get(route('settings.usage.index'))->assertForbidden();
        }
    }

    public function test_admin_can_link_a_clinic_to_an_organisation(): void
    {
        $admin = User::factory()->role(RoleName::Admin)->create();
        $organisation = Organisation::factory()->create();
        $facility = Facility::factory()->create(['organisation_id' => null]);

        $this->actingAs($admin)
            ->put(route('settings.facilities.update', $facility), [
                'name' => $facility->name,
                'code' => $facility->code,
                'facility_type_id' => $facility->facility_type_id,
                'area_id' => $facility->area_id,
                'ownership' => $facility->ownership->value,
                'organisation_id' => $organisation->id,
                'status' => $facility->status->value,
            ])
            ->assertRedirect(route('settings.facilities.index'));

        $this->assertSame($organisation->id, $facility->fresh()->organisation_id);

        $this->actingAs($admin)
            ->get(route('settings.facilities.show', $facility))
            ->assertOk()
            ->assertSee($organisation->name);
    }

    public function test_usage_report_counts_and_estimate_use_settings(): void
    {
        $admin = User::factory()->role(RoleName::Admin)->create();
        $organisation = Organisation::factory()->create([
            'billing_plan' => BillingPlan::PerClinic,
            'contract_start' => '2027-01-05',
        ]);
        $clinic = Facility::factory()->create([
            'organisation_id' => $organisation->id,
            'status' => FacilityStatus::Active,
        ]);
        Facility::factory()->create([
            'organisation_id' => $organisation->id,
            'status' => FacilityStatus::Inactive,
        ]);
        $mother = Mother::factory()->create([
            'facility_id' => $clinic->id,
            'area_id' => $clinic->area_id,
            'status' => MotherStatus::Active,
            'first_name' => 'SecretMotherName',
            'phone' => '+211911111111',
        ]);
        Mother::factory()->create([
            'facility_id' => $clinic->id,
            'area_id' => $clinic->area_id,
            'status' => MotherStatus::Inactive,
        ]);
        SmsMessage::factory()->create([
            'mother_id' => $mother->id,
            'status' => SmsStatus::Sent,
            'sent_at' => '2027-01-10 08:00:00',
            'phone' => '+211911111111',
        ]);
        SmsMessage::factory()->create([
            'mother_id' => $mother->id,
            'status' => SmsStatus::Failed,
            'sent_at' => '2027-01-11 08:00:00',
        ]);

        Settings::set('pricing.currency', 'USD');
        Settings::set('pricing.per_clinic_month', '10.00');
        Settings::set('pricing.per_mother_month', '2.00');
        Settings::set('pricing.setup_fee', '50.00');
        Settings::set('pricing.sms_per_message', '0.10');

        $this->actingAs($admin)
            ->get(route('settings.usage.index', [
                'organisation_id' => $organisation->id,
                'month' => '2027-01',
            ]))
            ->assertOk()
            ->assertSee('1')
            ->assertSee(__('settings.usage_active_clinics'))
            ->assertSee(__('settings.usage_active_mothers'))
            ->assertSee('USD 60.10')
            ->assertDontSee('SecretMotherName')
            ->assertDontSee('+211911111111');
    }

    public function test_usage_exports_contain_counts_and_no_personal_data(): void
    {
        $admin = User::factory()->role(RoleName::Admin)->create();
        $organisation = Organisation::factory()->create(['name' => 'Count Only Org']);
        $clinic = Facility::factory()->create(['organisation_id' => $organisation->id]);
        $mother = Mother::factory()->create([
            'facility_id' => $clinic->id,
            'area_id' => $clinic->area_id,
            'first_name' => 'HiddenFirst',
            'last_name' => 'HiddenLast',
            'phone' => '+211922222222',
        ]);
        SmsMessage::factory()->create([
            'mother_id' => $mother->id,
            'status' => SmsStatus::Delivered,
            'sent_at' => now(),
            'phone' => '+211922222222',
        ]);

        $csv = $this->actingAs($admin)
            ->get(route('settings.usage.csv', [
                'organisation_id' => $organisation->id,
                'month' => now(config('app.display_timezone', 'Africa/Juba'))->format('Y-m'),
            ]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Count Only Org', $csv);
        $this->assertStringContainsString('active_clinics', $csv);
        $this->assertStringNotContainsString('HiddenFirst', $csv);
        $this->assertStringNotContainsString('HiddenLast', $csv);
        $this->assertStringNotContainsString('+211922222222', $csv);

        $pdf = $this->actingAs($admin)
            ->get(route('settings.usage.pdf', [
                'organisation_id' => $organisation->id,
                'month' => now(config('app.display_timezone', 'Africa/Juba'))->format('Y-m'),
            ]))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('HiddenFirst', $pdf);
        $this->assertStringNotContainsString('+211922222222', $pdf);
        $this->assertTrue(AuditLog::query()->where('action', AuditAction::Exported)->exists());
    }

    public function test_admin_can_save_empty_or_set_prices_and_changes_are_audited(): void
    {
        $admin = User::factory()->role(RoleName::Admin)->create();

        $this->actingAs($admin)
            ->get(route('settings.pricing.edit'))
            ->assertOk()
            ->assertSee(__('settings.pricing_help'));

        $this->actingAs($admin)
            ->put(route('settings.pricing.update'), [
                'currency' => 'USD',
                'per_clinic_month' => '15.5',
                'per_mother_month' => '',
                'setup_fee' => '40',
                'sms_per_message' => '0.05',
            ])
            ->assertRedirect();

        $this->assertSame('USD', Settings::get('pricing.currency'));
        $this->assertSame('15.50', Settings::get('pricing.per_clinic_month'));
        $this->assertSame('', Settings::get('pricing.per_mother_month'));
        $this->assertTrue(AuditLog::query()->where('auditable_type', 'system_setting')->where('action', AuditAction::Updated)->exists());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sample Health NGO',
            'type' => OrganisationType::Ngo->value,
            'contact_person' => 'Clinic Lead',
            'email' => 'lead@example.org',
            'phone' => '+211900000000',
            'status' => OrganisationStatus::Prospect->value,
            'billing_plan' => BillingPlan::PerClinic->value,
            'contract_start' => '2027-01-01',
            'contract_end' => '2027-12-31',
            'notes' => 'Pilot talks',
        ], $overrides);
    }
}
