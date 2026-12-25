<?php

namespace Tests\Feature\Settings;

use App\Enums\ContentStatus;
use App\Enums\MessageTemplateKey;
use App\Enums\RoleName;
use App\Enums\ScheduleAppliesTo;
use App\Enums\SmsEncoding;
use App\Exceptions\DomainException;
use App\Models\ConditionType;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\MessageTemplate;
use App\Models\ScheduleTemplate;
use App\Services\LookupService;
use App\Services\MessageTemplateService;
use App\Services\ScheduleTemplateService;
use App\Services\SmsLength;
use App\Support\LookupRegistry;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class LookupsSchedulesMessagesTest extends SettingsTestCase
{
    public function test_every_lookup_table_exists_with_seed_data_and_clinical_lists_are_draft(): void
    {
        foreach (LookupRegistry::all() as $model) {
            $this->assertTrue(Schema::hasTable((new $model)->getTable()));
            $this->assertTrue($model::query()->exists(), $model);
            if ($model::isClinical()) {
                $this->assertTrue($model::query()->where('is_draft', true)->exists(), $model);
            }
        }
    }

    public function test_used_lookup_cannot_be_deleted_and_deactivating_hides_it_from_pick_lists(): void
    {
        $type = FacilityType::query()->firstOrFail();
        Facility::factory()->create(['facility_type_id' => $type->id]);

        $this->expectException(DomainException::class);
        app(LookupService::class)->delete($type);
    }

    public function test_deactivated_lookup_is_hidden_from_new_pick_lists(): void
    {
        $type = FacilityType::query()->where('code', 'other')->firstOrFail();
        $type->update(['is_active' => false]);

        $this->assertFalse(FacilityType::query()->active()->where('id', $type->id)->exists());
        $this->assertTrue(FacilityType::query()->where('id', $type->id)->exists());
    }

    public function test_editing_lookup_code_after_creation_fails(): void
    {
        $admin = $this->admin();
        $type = FacilityType::query()->firstOrFail();

        $this->actingAs($admin)->put(route('settings.lookups.update', ['facility-types', $type->id]), [
            'code' => 'changed_code',
            'name' => $type->name,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertSame($type->code, $type->fresh()->code);
    }

    public function test_only_clinical_approver_can_approve_and_renaming_returns_to_draft(): void
    {
        $admin = $this->admin();
        $lead = $this->userWithRole(RoleName::ClinicalLead);
        $condition = ConditionType::query()->firstOrFail();

        $this->actingAs($admin)->post(route('settings.lookups.approve', ['condition-types', $condition->id]))->assertForbidden();

        $this->actingAs($lead)->post(route('settings.lookups.approve', ['condition-types', $condition->id]))->assertRedirect();
        $condition->refresh();
        $this->assertFalse($condition->is_draft);
        $this->assertSame($lead->id, $condition->approved_by);
        $this->assertNotNull($condition->approved_at);

        app(LookupService::class)->update($condition, ['name' => 'Renamed condition']);
        $this->assertTrue($condition->fresh()->is_draft);
    }

    public function test_draft_banner_shows_until_all_clinical_lists_are_approved(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('dashboard'))->assertSee(__('settings.clinical_banner'));

        foreach (LookupRegistry::clinical() as $model) {
            $model::query()->update(['is_draft' => false]);
        }

        $this->actingAs($admin)->get(route('dashboard'))->assertDontSee(__('settings.clinical_banner'));
    }

    public function test_vaccine_dose_without_vaccine_and_dose_fails_and_birth_date_anchor_fails_on_pregnancy_template(): void
    {
        $template = ScheduleTemplate::query()->where('applies_to', ScheduleAppliesTo::Pregnancy)->firstOrFail();
        $service = app(ScheduleTemplateService::class);

        try {
            $service->assertItem($template, [
                'event_type' => 'vaccine_dose',
                'anchor' => 'lmp',
                'vaccine_id' => null,
                'dose_number' => null,
            ]);
            $this->fail('Expected validation exception');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('vaccine_id', $e->errors());
        }

        $this->expectException(ValidationException::class);
        $service->assertItem($template, [
            'event_type' => 'anc_contact',
            'anchor' => 'birth_date',
        ]);
    }

    public function test_approving_new_schedule_version_retires_old_approved_templates_are_locked_and_copy_creates_draft(): void
    {
        $lead = $this->userWithRole(RoleName::ClinicalLead);
        $admin = $this->admin();
        $template = ScheduleTemplate::query()->where('applies_to', ScheduleAppliesTo::Pregnancy)->firstOrFail();

        $this->actingAs($lead)->post(route('settings.schedules.approve', $template))->assertRedirect();
        $this->assertSame(ContentStatus::Approved, $template->fresh()->status);

        $this->actingAs($admin)->put(route('settings.schedules.update', $template), [
            'name' => 'Changed name',
        ])->assertRedirect();
        $this->assertNotSame('Changed name', $template->fresh()->name);

        $this->actingAs($admin)->post(route('settings.schedules.copy', $template))->assertRedirect();
        $copy = ScheduleTemplate::query()->where('applies_to', ScheduleAppliesTo::Pregnancy)->where('version', 2)->firstOrFail();
        $this->assertSame(ContentStatus::Draft, $copy->status);
        $this->assertSame($template->items()->count(), $copy->items()->count());

        $this->actingAs($lead)->post(route('settings.schedules.approve', $copy))->assertRedirect();
        $this->assertSame(ContentStatus::Retired, $template->fresh()->status);
        $this->assertSame(ContentStatus::Approved, $copy->fresh()->status);
    }

    public function test_pregnancy_preview_with_lmp_2027_01_01_shows_first_contact_on_2027_03_26_and_eight_contacts(): void
    {
        $template = ScheduleTemplate::query()->where('applies_to', ScheduleAppliesTo::Pregnancy)->firstOrFail();
        $rows = app(ScheduleTemplateService::class)->preview($template, Carbon::parse('2027-01-01'));
        $anc = collect($rows)->where('event_type', 'anc_contact');

        $this->assertCount(8, $anc);
        $this->assertSame('2027-03-26', $anc->first()['due_date']);
        $this->assertNotEmpty($anc->first()['window_start']);
    }

    public function test_baby_preview_shows_seeded_vaccine_dates(): void
    {
        $template = ScheduleTemplate::query()->where('applies_to', ScheduleAppliesTo::Baby)->firstOrFail();
        $rows = collect(app(ScheduleTemplateService::class)->preview($template, Carbon::parse('2027-01-15')));

        $this->assertSame('2027-01-15', $rows->firstWhere('label', 'BCG')['due_date']);
        $this->assertSame('2027-01-15', $rows->firstWhere('label', 'OPV 0')['due_date']);
        $this->assertSame('2027-02-26', $rows->firstWhere('label', 'Penta 1')['due_date']);
        $this->assertSame('2027-10-15', $rows->firstWhere('label', 'Measles (MCV) 1')['due_date']);
        $this->assertSame('2028-07-15', $rows->firstWhere('label', 'Measles (MCV) 2')['due_date']);
    }

    public function test_every_seeded_template_has_source_reference(): void
    {
        $this->assertSame(0, ScheduleTemplate::query()->whereNull('source_reference')->orWhere('source_reference', '')->count());
    }

    public function test_unknown_placeholder_and_condition_name_are_rejected(): void
    {
        $service = app(MessageTemplateService::class);

        $this->expectException(ValidationException::class);
        $service->assertBody('Hello {unknown_field}');
    }

    public function test_template_containing_hiv_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        app(MessageTemplateService::class)->assertBody('Please come in about HIV');
    }

    public function test_sms_parts_for_gsm7_and_ucs2(): void
    {
        $gsm = SmsLength::measure(str_repeat('a', 161), SmsEncoding::Gsm7);
        $ucs = SmsLength::measure(str_repeat('ب', 71), SmsEncoding::Ucs2);

        $this->assertSame(2, $gsm['parts']);
        $this->assertSame(2, $ucs['parts']);
        $this->assertSame(1, SmsLength::measure(str_repeat('a', 160), SmsEncoding::Gsm7)['parts']);
        $this->assertSame(1, SmsLength::measure(str_repeat('ب', 70), SmsEncoding::Ucs2)['parts']);
    }

    public function test_only_one_approved_template_per_key_and_language(): void
    {
        $lead = $this->userWithRole(RoleName::ClinicalLead);
        $first = MessageTemplate::query()->where('key', MessageTemplateKey::VisitReminder)->where('version', 1)->firstOrFail();

        $this->actingAs($lead)->post(route('settings.messages.approve', $first), ['privacy_confirmed' => 1])->assertRedirect();

        $second = app(MessageTemplateService::class)->create([
            'key' => MessageTemplateKey::VisitReminder,
            'language_code' => 'en',
            'body' => 'Draft. Hello {first_name}, visit on {visit_date}.',
        ]);

        $this->actingAs($lead)->post(route('settings.messages.approve', $second), ['privacy_confirmed' => 1])->assertRedirect();

        $this->assertSame(ContentStatus::Retired, $first->fresh()->status);
        $this->assertSame(1, MessageTemplate::query()->where('key', MessageTemplateKey::VisitReminder)->where('language_code', 'en')->where('status', ContentStatus::Approved)->count());
    }

    public function test_translation_grid_shows_missing_languages(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('settings.messages.index'))
            ->assertOk()
            ->assertSee('pga')
            ->assertSee('missing');
    }

    public function test_policy_allows_admin_and_denies_midwife_for_settings_actions(): void
    {
        $admin = $this->admin();
        $midwife = $this->userWithRole(RoleName::Midwife);

        $this->assertTrue($admin->can('areas.manage'));
        $this->assertFalse($midwife->can('areas.manage'));
        $this->assertTrue($this->userWithRole(RoleName::ClinicalLead)->can('lookups.approve_clinical'));
        $this->assertFalse($admin->can('lookups.approve_clinical'));
    }
}
