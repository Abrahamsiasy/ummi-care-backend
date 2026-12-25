<?php

namespace Tests\Feature\Schedules;

use App\Enums\BabyStatus;
use App\Enums\ContentStatus;
use App\Enums\PregnancyStatus;
use App\Enums\RoleName;
use App\Enums\ScheduleAppliesTo;
use App\Enums\ScheduleCancelReason;
use App\Enums\ScheduleCondition;
use App\Enums\ScheduleEventType;
use App\Enums\ScheduleGenerationStatus;
use App\Enums\ScheduleItemStatus;
use App\Events\ScheduleItemMissed;
use App\Exceptions\DomainException;
use App\Models\AuditLog;
use App\Models\Baby;
use App\Models\ConditionType;
use App\Models\Delivery;
use App\Models\Mother;
use App\Models\Pregnancy;
use App\Models\ScheduleItem;
use App\Models\ScheduleTemplate;
use App\Models\ScheduleTemplateItem;
use App\Models\Vaccine;
use App\Services\Babies\BabyService;
use App\Services\Mothers\HealthRecordService;
use App\Services\Mothers\PregnancyService;
use App\Services\Mothers\RiskAssessmentService;
use App\Services\ScheduleGenerator;
use App\Services\SchedulePreviewService;
use App\Services\ScheduleQueries;
use App\Services\ScheduleService;
use App\Services\Settings;
use App\Support\ScheduleVisit;
use App\Support\Today;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Feature\Babies\BabyTestCase;

class ScheduleEngineTest extends BabyTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Today::freeze('2026-12-25');
        Carbon::setTestNow(CarbonImmutable::parse('2026-12-25 09:00:00', 'Africa/Juba')->utc());
    }

    protected function tearDown(): void
    {
        Today::unfreeze();
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_mother_registered_at_ten_weeks_gets_eight_contacts_and_delivery_due(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $lmp = Today::date()->subWeeks(10);
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 200 001',
            'pregnancy' => ['lmp_date' => $lmp->toDateString()],
        ]);

        $items = ScheduleItem::query()->where('mother_id', $mother->id)->where('subject_type', 'mother')->get();
        $anc = $items->where('event_type', ScheduleEventType::AncContact);
        $delivery = $items->firstWhere('event_type', ScheduleEventType::DeliveryDue);
        $first = $anc->sortBy('due_date')->first();

        $this->assertCount(8, $anc);
        $this->assertNotNull($delivery);
        $this->assertSame($mother->activePregnancy->edd_date->toDateString(), $delivery->due_date->toDateString());
        $this->assertSame($lmp->addDays(84)->toDateString(), $first->due_date->toDateString());
        $this->assertContains($first->status, [ScheduleItemStatus::Upcoming, ScheduleItemStatus::Due]);
    }

    public function test_mother_registered_at_twenty_two_weeks_skips_windows_that_already_ended(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $registration = Today::date();
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 200 002',
            'pregnancy' => ['lmp_date' => $registration->subWeeks(22)->toDateString()],
        ]);

        $items = ScheduleItem::query()->where('mother_id', $mother->id)->where('event_type', ScheduleEventType::AncContact)->get();
        foreach ($items as $item) {
            $this->assertTrue($item->window_end->gte($registration));
        }
        $this->assertFalse($items->contains(fn (ScheduleItem $item) => $item->label === 'ANC contact 1'));
    }

    public function test_no_usable_template_leaves_pending_then_generate_pending_creates_items(): void
    {
        Settings::set('schedule.allow_draft_templates', false);
        ScheduleTemplate::query()->update(['status' => ContentStatus::Draft]);

        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 200 003']);
        $pregnancy = $mother->activePregnancy->fresh();

        $this->assertSame(0, ScheduleItem::query()->where('mother_id', $mother->id)->count());
        $this->assertSame(ScheduleGenerationStatus::Pending, $pregnancy->schedule_status);

        $template = ScheduleTemplate::query()->where('applies_to', ScheduleAppliesTo::Pregnancy)->firstOrFail();
        $template->update(['status' => ContentStatus::Approved]);
        Artisan::call('schedule:generate-pending');

        $this->assertGreaterThan(0, ScheduleItem::query()->where('mother_id', $mother->id)->count());
        $this->assertSame(ScheduleGenerationStatus::Generated, $pregnancy->fresh()->schedule_status);
    }

    public function test_generator_is_idempotent_and_duplicate_open_key_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 200 004']);
        $pregnancy = $mother->activePregnancy;
        $before = ScheduleItem::query()->where('pregnancy_id', $pregnancy->id)->count();

        app(ScheduleGenerator::class)->forPregnancy($pregnancy->fresh(['mother']));
        $this->assertSame($before, ScheduleItem::query()->where('pregnancy_id', $pregnancy->id)->count());

        $item = ScheduleItem::query()->where('pregnancy_id', $pregnancy->id)->whereNotNull('schedule_template_item_id')->firstOrFail();

        $this->expectException(QueryException::class);
        DB::table('schedule_items')->insert([
            'uuid' => (string) Str::uuid(),
            'subject_type' => $item->subject_type,
            'subject_id' => $item->subject_id,
            'mother_id' => $item->mother_id,
            'pregnancy_id' => $item->pregnancy_id,
            'applies_to' => $item->applies_to->value,
            'schedule_template_id' => $item->schedule_template_id,
            'schedule_template_item_id' => $item->schedule_template_item_id,
            'event_type' => $item->event_type->value,
            'label' => $item->label,
            'condition' => $item->condition->value,
            'send_reminder' => 1,
            'anchor_date' => $item->anchor_date->toDateString(),
            'due_date' => $item->due_date->toDateString(),
            'window_start' => $item->window_start->toDateString(),
            'window_end' => $item->window_end->toDateString(),
            'is_manual' => 0,
            'status' => 'upcoming',
            'status_changed_at' => now(),
            'completed_late' => 0,
            'version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_high_risk_only_item_is_created_only_for_high_risk_pregnancy(): void
    {
        $template = ScheduleTemplate::query()->where('applies_to', ScheduleAppliesTo::Pregnancy)->firstOrFail();
        ScheduleTemplateItem::query()->create([
            'schedule_template_id' => $template->id,
            'sequence' => 20,
            'label' => 'High risk extra contact',
            'event_type' => ScheduleEventType::AncContact,
            'anchor' => 'lmp',
            'offset_days' => 160,
            'offset_months' => 0,
            'window_before_days' => 7,
            'window_after_days' => 7,
            'condition' => ScheduleCondition::HighRiskOnly,
            'send_reminder' => true,
            'is_active' => true,
        ]);

        $clinic = $this->clinic();
        $admin = $this->admin();
        $normal = $this->registerMother($admin, $clinic, ['phone' => '0912 200 005']);
        $this->assertFalse(ScheduleItem::query()->where('mother_id', $normal->id)->where('label', 'High risk extra contact')->exists());

        $high = $this->registerMother($admin, $clinic, [
            'first_name' => 'High',
            'phone' => '0912 200 006',
            'pregnancy' => ['lmp_date' => Today::date()->subWeeks(20)->toDateString(), 'fetuses_count' => 2],
        ]);
        $this->assertTrue($high->fresh()->is_high_risk);
        $this->assertTrue(ScheduleItem::query()->where('mother_id', $high->id)->where('label', 'High risk extra contact')->exists());
    }

    public function test_baby_registered_at_ten_weeks_gets_past_vaccines_as_missed_without_missed_event(): void
    {
        Event::fake([ScheduleItemMissed::class]);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912 200 007',
        ]);
        $delivery = $this->recordDelivery($midwife, $mother, [
            'delivery_date' => Today::date()->subWeeks(10)->toDateString(),
        ]);
        $baby = $delivery->babies->first();

        $bcg = ScheduleItem::query()->where('baby_id', $baby->id)->where('label', 'BCG')->first();
        $this->assertNotNull($bcg);
        $this->assertSame(ScheduleItemStatus::Missed, $bcg->status);
        Event::assertNotDispatched(ScheduleItemMissed::class);

        $bcgVaccine = Vaccine::query()->where('code', 'bcg')->firstOrFail();
        app(HealthRecordService::class)->addVaccination($baby, [
            'vaccine_id' => $bcgVaccine->id,
            'dose_number' => 1,
            'given_date' => Today::date()->toDateString(),
            'source' => 'card',
        ]);
        $this->assertSame(ScheduleItemStatus::Completed, $bcg->fresh()->status);
    }

    public function test_stillbirth_gets_no_items_and_schedule_not_needed(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912 200 008',
        ]);
        $delivery = $this->recordDelivery($midwife, $mother, [
            'babies' => [[
                'birth_outcome' => 'stillbirth',
                'sex' => 'female',
                'birth_weight_g' => 2100,
            ]],
        ]);
        $baby = $delivery->babies->first()->fresh();

        $this->assertSame(0, ScheduleItem::query()->where('baby_id', $baby->id)->count());
        $this->assertSame(ScheduleGenerationStatus::NotNeeded, $baby->schedule_status);
    }

    public function test_daily_job_moves_due_and_missed_and_fires_missed_once(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 200 009']);
        $item = ScheduleItem::query()->where('mother_id', $mother->id)->where('event_type', ScheduleEventType::AncContact)->orderBy('due_date')->firstOrFail();
        $item->update([
            'status' => ScheduleItemStatus::Upcoming,
            'window_start' => '2026-12-26',
            'window_end' => '2026-12-28',
            'due_date' => '2026-12-27',
        ]);

        Today::freeze('2026-12-26');
        Artisan::call('schedule:refresh-statuses');
        $this->assertSame(ScheduleItemStatus::Due, $item->fresh()->status);

        Event::fake([ScheduleItemMissed::class]);
        Today::freeze('2026-12-29');
        Artisan::call('schedule:refresh-statuses');
        $this->assertSame(ScheduleItemStatus::Missed, $item->fresh()->status);
        Event::assertDispatched(ScheduleItemMissed::class, 1);

        Artisan::call('schedule:refresh-statuses');
        Event::assertDispatched(ScheduleItemMissed::class, 1);
    }

    public function test_today_at_2330_utc_is_the_next_juba_day_for_the_job(): void
    {
        Today::unfreeze();
        Carbon::setTestNow(CarbonImmutable::parse('2026-12-25 23:30:00', 'UTC'));
        $this->assertSame('2026-12-26', Today::date()->toDateString());

        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 200 010']);
        $item = ScheduleItem::query()->where('mother_id', $mother->id)->orderBy('due_date')->firstOrFail();
        $item->update([
            'status' => ScheduleItemStatus::Upcoming,
            'window_start' => '2026-12-26',
            'window_end' => '2026-12-28',
            'due_date' => '2026-12-26',
        ]);

        Artisan::call('schedule:refresh-statuses');
        $this->assertSame(ScheduleItemStatus::Due, $item->fresh()->status);
    }

    public function test_completing_a_missed_item_sets_late_and_keeps_missed_on(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 200 011']);
        $item = ScheduleItem::query()->where('mother_id', $mother->id)->where('event_type', ScheduleEventType::AncContact)->firstOrFail();
        $item->update([
            'status' => ScheduleItemStatus::Missed,
            'missed_on' => '2026-12-20',
            'window_end' => '2026-12-19',
        ]);

        app(ScheduleService::class)->completeForVisit(new ScheduleVisit(
            'mother',
            $mother->id,
            'anc',
            Today::date(),
            $item->id,
        ));

        $item->refresh();
        $this->assertSame(ScheduleItemStatus::Completed, $item->status);
        $this->assertTrue($item->completed_late);
        $this->assertSame('2026-12-20', $item->missed_on->toDateString());
    }

    public function test_deleting_the_visit_that_completed_an_item_restores_status_from_dates(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 200 012']);
        $item = ScheduleItem::query()->where('mother_id', $mother->id)->where('status', ScheduleItemStatus::Due)->first()
            ?? ScheduleItem::query()->where('mother_id', $mother->id)->firstOrFail();

        app(ScheduleService::class)->completeForVisit(new ScheduleVisit(
            'mother',
            $mother->id,
            'anc',
            Today::date(),
            $item->id,
        ));
        $this->assertSame(ScheduleItemStatus::Completed, $item->fresh()->status);

        app(ScheduleService::class)->undoVisit(null, $item->id);
        $this->assertTrue($item->fresh()->status->isOpen());
    }

    public function test_changing_edd_by_fourteen_days_moves_open_items_and_writes_audit_rows(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 200 013',
            'pregnancy' => ['lmp_date' => Today::date()->subWeeks(12)->toDateString()],
        ]);
        $pregnancy = $mother->activePregnancy;
        $open = ScheduleItem::query()->where('pregnancy_id', $pregnancy->id)->open()->get();
        $completed = $open->first();
        $completed->update([
            'status' => ScheduleItemStatus::Completed,
            'completed_by' => 'manual',
            'completed_on' => Today::date()->toDateString(),
        ]);
        $before = $open->skip(1)->first();
        $oldDue = $before->due_date->toDateString();
        $completedDue = $completed->due_date->toDateString();

        app(PregnancyService::class)->update($pregnancy, [
            'lmp_date' => $pregnancy->lmp_date->copy()->addDays(14)->toDateString(),
        ]);

        $this->assertSame(Carbon::parse($oldDue)->addDays(14)->toDateString(), $before->fresh()->due_date->toDateString());
        $this->assertSame($completedDue, $completed->fresh()->due_date->toDateString());
        $this->assertTrue(AuditLog::query()->where('auditable_type', 'schedule_item')->where('auditable_id', $before->id)->exists());
    }

    public function test_edd_change_that_puts_upcoming_window_in_the_past_cancels_without_missed_event(): void
    {
        Event::fake([ScheduleItemMissed::class]);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 200 014',
            'pregnancy' => ['lmp_date' => Today::date()->subWeeks(8)->toDateString()],
        ]);
        $item = ScheduleItem::query()->where('mother_id', $mother->id)->where('label', 'ANC contact 2')->firstOrFail();
        $this->assertSame(ScheduleItemStatus::Upcoming, $item->status);

        app(PregnancyService::class)->update($mother->activePregnancy, [
            'lmp_date' => Today::date()->subWeeks(22)->toDateString(),
        ]);

        $this->assertSame(ScheduleItemStatus::Cancelled, $item->fresh()->status);
        $this->assertSame(ScheduleCancelReason::Recalculated, $item->fresh()->cancel_reason);
        Event::assertNotDispatched(ScheduleItemMissed::class);
    }

    public function test_becoming_high_risk_adds_future_items_and_returning_to_normal_cancels_them(): void
    {
        $template = ScheduleTemplate::query()->where('applies_to', ScheduleAppliesTo::Pregnancy)->firstOrFail();
        ScheduleTemplateItem::query()->create([
            'schedule_template_id' => $template->id,
            'sequence' => 21,
            'label' => 'High risk later contact',
            'event_type' => ScheduleEventType::AncContact,
            'anchor' => 'lmp',
            'offset_days' => 200,
            'offset_months' => 0,
            'window_before_days' => 7,
            'window_after_days' => 7,
            'condition' => ScheduleCondition::HighRiskOnly,
            'send_reminder' => true,
            'is_active' => true,
        ]);

        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 200 015',
            'primary_midwife_id' => $this->makeStaff(RoleName::Midwife, [], $clinic)->id,
        ]);
        $condition = ConditionType::query()->where('code', 'high_blood_pressure')->firstOrFail();
        $row = app(HealthRecordService::class)->addCondition($mother, [
            'condition_type_id' => $condition->id,
            'source' => 'self_reported',
        ]);
        $this->assertTrue(ScheduleItem::query()->where('mother_id', $mother->id)->where('label', 'High risk later contact')->open()->exists());

        app(HealthRecordService::class)->resolveCondition($row);
        $mother->activePregnancy->update(['risk_source' => 'auto']);
        app(RiskAssessmentService::class)->assess($mother->activePregnancy->fresh());
        $item = ScheduleItem::query()->where('mother_id', $mother->id)->where('label', 'High risk later contact')->first();
        $this->assertSame(ScheduleItemStatus::Cancelled, $item->status);
        $this->assertSame(ScheduleCancelReason::NoLongerHighRisk, $item->cancel_reason);
    }

    public function test_recording_a_delivery_completes_delivery_due_cancels_pregnancy_items_and_creates_postnatal_and_baby_items(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912 200 016',
        ]);
        $deliveryDue = ScheduleItem::query()->where('mother_id', $mother->id)->where('event_type', ScheduleEventType::DeliveryDue)->firstOrFail();

        $delivery = $this->recordDelivery($midwife, $mother);
        $baby = $delivery->babies->first();

        $this->assertSame(ScheduleItemStatus::Completed, $deliveryDue->fresh()->status);
        $this->assertSame('delivery', $deliveryDue->fresh()->completed_by->value);
        $this->assertTrue(
            ScheduleItem::query()->where('pregnancy_id', $delivery->pregnancy_id)->where('applies_to', ScheduleAppliesTo::Pregnancy)->where('event_type', '!=', ScheduleEventType::DeliveryDue)->open()->doesntExist()
        );
        $this->assertGreaterThan(0, ScheduleItem::query()->where('mother_id', $mother->id)->where('applies_to', ScheduleAppliesTo::PostnatalMother)->count());
        $this->assertGreaterThan(0, ScheduleItem::query()->where('baby_id', $baby->id)->count());
    }

    public function test_mother_who_died_at_delivery_gets_no_postnatal_items_but_babies_get_baby_items(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912 200 017',
        ]);
        $delivery = $this->recordDelivery($midwife, $mother, [
            'mother_outcome' => 'died',
            'mother_death_date' => Today::date()->toDateString(),
            'babies' => [[
                'birth_outcome' => 'live_birth',
                'sex' => 'female',
                'birth_weight_g' => 3000,
                'caregiver_name' => 'Aunt',
                'caregiver_relationship' => 'aunt',
            ]],
        ]);

        $this->assertSame(0, ScheduleItem::query()->where('mother_id', $mother->id)->where('applies_to', ScheduleAppliesTo::PostnatalMother)->count());
        $this->assertGreaterThan(0, ScheduleItem::query()->where('baby_id', $delivery->babies->first()->id)->count());
    }

    public function test_baby_death_cancels_open_items_with_subject_died(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912 200 018',
        ]);
        $baby = $this->recordDelivery($midwife, $mother)->babies->first();
        $this->assertGreaterThan(0, ScheduleItem::query()->where('baby_id', $baby->id)->open()->count());

        app(BabyService::class)->changeStatus($baby, BabyStatus::Died, [
            'death_date' => Today::date()->toDateString(),
        ], $midwife);

        $this->assertSame(0, ScheduleItem::query()->where('baby_id', $baby->id)->open()->count());
        $this->assertTrue(ScheduleItem::query()->where('baby_id', $baby->id)->where('cancel_reason', ScheduleCancelReason::SubjectDied)->exists());
    }

    public function test_ending_a_pregnancy_early_cancels_open_items_with_pregnancy_ended(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 200 019']);
        app(PregnancyService::class)->changeStatus($mother->activePregnancy, PregnancyStatus::EndedEarly, 'miscarriage', Today::date()->toDateString());

        $this->assertSame(0, ScheduleItem::query()->where('mother_id', $mother->id)->where('applies_to', ScheduleAppliesTo::Pregnancy)->open()->count());
        $this->assertTrue(ScheduleItem::query()->where('mother_id', $mother->id)->where('cancel_reason', ScheduleCancelReason::PregnancyEnded)->exists());
    }

    public function test_anc_visit_matching_prefers_due_then_missed_then_early_upcoming(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 200 020',
            'pregnancy' => ['lmp_date' => Today::date()->subWeeks(12)->toDateString()],
        ]);
        $service = app(ScheduleService::class);
        $due = ScheduleItem::query()->where('mother_id', $mother->id)->where('event_type', ScheduleEventType::AncContact)->orderBy('due_date')->firstOrFail();
        $due->update(['status' => ScheduleItemStatus::Due, 'window_start' => Today::date()->toDateString(), 'window_end' => Today::date()->addDays(7)->toDateString()]);

        $matched = $service->completeForVisit(new ScheduleVisit('mother', $mother->id, 'anc', Today::date()));
        $this->assertSame($due->id, $matched?->id);

        $missed = ScheduleItem::query()->where('mother_id', $mother->id)->where('event_type', ScheduleEventType::AncContact)->open()->orderBy('due_date')->firstOrFail();
        $missed->update(['status' => ScheduleItemStatus::Missed, 'missed_on' => Today::date()->toDateString()]);
        ScheduleItem::query()->where('mother_id', $mother->id)->where('event_type', ScheduleEventType::AncContact)->where('status', ScheduleItemStatus::Due)->update(['status' => ScheduleItemStatus::Upcoming, 'window_start' => Today::date()->addDays(20)->toDateString()]);
        $matchedMissed = $service->completeForVisit(new ScheduleVisit('mother', $mother->id, 'anc', Today::date()));
        $this->assertSame($missed->id, $matchedMissed?->id);

        $upcoming = ScheduleItem::query()->where('mother_id', $mother->id)->where('event_type', ScheduleEventType::AncContact)->where('status', ScheduleItemStatus::Upcoming)->orderBy('due_date')->first();
        if ($upcoming) {
            $upcoming->update(['window_start' => Today::date()->addDays(10)->toDateString(), 'window_end' => Today::date()->addDays(20)->toDateString()]);
            ScheduleItem::query()->where('mother_id', $mother->id)->where('event_type', ScheduleEventType::AncContact)->open()->where('id', '!=', $upcoming->id)->update(['status' => ScheduleItemStatus::Cancelled, 'cancel_reason' => 'manual']);
            $matchedEarly = $service->completeForVisit(new ScheduleVisit('mother', $mother->id, 'anc', Today::date()));
            $this->assertSame($upcoming->id, $matchedEarly?->id);
        }

        ScheduleItem::query()->where('mother_id', $mother->id)->open()->update(['status' => ScheduleItemStatus::Cancelled, 'cancel_reason' => 'manual']);
        $this->assertNull($service->completeForVisit(new ScheduleVisit('mother', $mother->id, 'anc', Today::date())));
    }

    public function test_visit_with_item_id_from_another_mother_fails_with_422(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $one = $this->registerMother($admin, $clinic, ['phone' => '0912 200 021']);
        $two = $this->registerMother($admin, $clinic, ['first_name' => 'Two', 'phone' => '0912 200 022']);
        $item = ScheduleItem::query()->where('mother_id', $one->id)->open()->firstOrFail();

        try {
            app(ScheduleService::class)->completeForVisit(new ScheduleVisit('mother', $two->id, 'anc', Today::date(), $item->id));
            $this->fail('Expected 422');
        } catch (DomainException $e) {
            $this->assertSame(422, $e->status);
        }
    }

    public function test_vaccination_completes_the_item_with_the_same_vaccine_and_dose(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912 200 023',
        ]);
        $baby = $this->recordDelivery($midwife, $mother)->babies->first();
        $bcg = Vaccine::query()->where('code', 'bcg')->firstOrFail();

        app(HealthRecordService::class)->addVaccination($baby, [
            'vaccine_id' => $bcg->id,
            'dose_number' => 1,
            'given_date' => Today::date()->toDateString(),
            'source' => 'card',
        ]);

        $item = ScheduleItem::query()->where('baby_id', $baby->id)->where('label', 'BCG')->firstOrFail();
        $this->assertSame(ScheduleItemStatus::Completed, $item->status);
        $this->assertSame('vaccination', $item->completed_by->value);
    }

    public function test_reschedule_requires_reason_sets_original_due_date_and_edd_changes_do_not_move_it(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 200 024',
            'pregnancy' => ['lmp_date' => Today::date()->subWeeks(12)->toDateString()],
        ]);
        $item = ScheduleItem::query()->where('mother_id', $mother->id)->open()->orderBy('due_date')->firstOrFail();
        $original = $item->due_date->toDateString();

        try {
            app(ScheduleService::class)->reschedule($item, Today::date()->addDays(3)->toDateString(), '', $admin);
            $this->fail('Expected reason required');
        } catch (DomainException) {
        }

        app(ScheduleService::class)->reschedule($item, Today::date()->addDays(3)->toDateString(), 'travel', $admin);
        $this->assertSame($original, $item->fresh()->original_due_date->toDateString());

        app(PregnancyService::class)->update($mother->activePregnancy, [
            'lmp_date' => $mother->activePregnancy->lmp_date->copy()->addDays(14)->toDateString(),
        ]);
        $this->assertSame(Today::date()->addDays(3)->toDateString(), $item->fresh()->due_date->toDateString());
    }

    public function test_midwife_cannot_cancel_an_item_and_supervisor_can(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 200 025',
            'primary_midwife_id' => $midwife->id,
        ]);
        $item = ScheduleItem::query()->where('mother_id', $mother->id)->open()->firstOrFail();

        $this->actingAs($midwife)->post(route('schedules.cancel', $item), ['note' => 'no'])->assertForbidden();
        $this->actingAs($supervisor)->post(route('schedules.cancel', $item), ['note' => 'clinic decision'])->assertRedirect();
        $this->assertSame(ScheduleItemStatus::Cancelled, $item->fresh()->status);
    }

    public function test_apply_template_dry_run_changes_nothing_and_real_run_replaces_only_upcoming(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 200 026',
            'pregnancy' => ['lmp_date' => Today::date()->subWeeks(8)->toDateString()],
        ]);
        $old = ScheduleTemplate::query()->where('applies_to', ScheduleAppliesTo::Pregnancy)->firstOrFail();
        $old->update(['status' => ContentStatus::Retired]);
        $next = ScheduleTemplate::query()->create([
            'name' => 'ANC v2',
            'applies_to' => ScheduleAppliesTo::Pregnancy,
            'version' => 2,
            'status' => ContentStatus::Approved,
            'source_reference' => 'test',
        ]);
        foreach ($old->items as $item) {
            ScheduleTemplateItem::query()->create($item->only([
                'sequence', 'label', 'event_type', 'anchor', 'offset_days', 'offset_months',
                'window_before_days', 'window_after_days', 'vaccine_id', 'dose_number', 'condition', 'send_reminder', 'is_active',
            ]) + ['schedule_template_id' => $next->id]);
        }

        $due = ScheduleItem::query()->where('mother_id', $mother->id)->where('status', ScheduleItemStatus::Upcoming)->first();
        $due?->update(['status' => ScheduleItemStatus::Due]);
        $upcomingCount = ScheduleItem::query()->where('mother_id', $mother->id)->where('status', ScheduleItemStatus::Upcoming)->count();

        Artisan::call('schedule:apply-template', ['template_id' => $next->id, '--dry-run' => true]);
        $this->assertSame($upcomingCount, ScheduleItem::query()->where('mother_id', $mother->id)->where('status', ScheduleItemStatus::Upcoming)->count());
        $this->assertStringContainsString('Upcoming items to replace', Artisan::output());

        Artisan::call('schedule:apply-template', ['template_id' => $next->id]);
        $this->assertTrue(ScheduleItem::query()->where('mother_id', $mother->id)->where('cancel_reason', ScheduleCancelReason::TemplateReplaced)->exists() || $upcomingCount === 0);
        if ($due) {
            $this->assertSame(ScheduleItemStatus::Due, $due->fresh()->status);
        }
    }

    public function test_worklists_are_scoped_to_visible_mothers_and_sort_high_risk_first(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $other = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $mine = $this->registerMother($admin, $clinic, ['phone' => '0912 200 027', 'primary_midwife_id' => $midwife->id]);
        $theirs = $this->registerMother($admin, $clinic, ['first_name' => 'Other', 'phone' => '0912 200 028', 'primary_midwife_id' => $other->id]);
        $mine->update(['is_high_risk' => true]);

        ScheduleItem::query()->whereIn('mother_id', [$mine->id, $theirs->id])->update(['status' => ScheduleItemStatus::Due]);

        $rows = app(ScheduleQueries::class)->dueToday($midwife);
        $this->assertTrue($rows->every(fn (ScheduleItem $item) => $item->mother_id === $mine->id));
        $this->assertFalse($rows->contains(fn (ScheduleItem $item) => $item->mother_id === $theirs->id));

        $adminRows = app(ScheduleQueries::class)->dueToday($admin);
        $this->assertSame($mine->id, $adminRows->first()?->mother_id);
    }

    public function test_baby_vaccine_with_offset_months_nine_is_due_on_2027_10_15(): void
    {
        Today::freeze('2027-01-15');
        Carbon::setTestNow(CarbonImmutable::parse('2027-01-15 09:00:00', 'Africa/Juba')->utc());
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912 200 029',
            'pregnancy' => ['lmp_date' => '2026-04-10'],
        ]);
        $baby = $this->recordDelivery($midwife, $mother, ['delivery_date' => '2027-01-15'])->babies->first();
        $item = ScheduleItem::query()->where('baby_id', $baby->id)->where('label', 'Measles (MCV) 1')->firstOrFail();

        $this->assertSame('2027-10-15', $item->due_date->toDateString());
        $preview = app(SchedulePreviewService::class)->forBaby('2027-01-15');
        $this->assertSame('2027-10-15', collect($preview)->firstWhere('label', 'Measles (MCV) 1')['due_date']);
    }

    public function test_baby_registered_at_sixty_two_months_cancels_vaccines_past_catch_up_age(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $birth = Today::date()->subMonths(62);
        $mother = Mother::factory()->create([
            'facility_id' => $clinic->id,
            'area_id' => $clinic->area_id,
            'registered_by' => $admin->id,
            'registration_date' => Today::date()->toDateString(),
        ]);
        $pregnancy = Pregnancy::factory()->delivered()->create([
            'mother_id' => $mother->id,
            'lmp_date' => $birth->copy()->subDays(280)->toDateString(),
            'edd_date' => $birth->toDateString(),
            'outcome_date' => $birth->toDateString(),
        ]);
        $delivery = Delivery::factory()->create([
            'pregnancy_id' => $pregnancy->id,
            'mother_id' => $mother->id,
            'delivery_date' => $birth->toDateString(),
            'recorded_by' => $admin->id,
        ]);
        $baby = Baby::factory()->create([
            'mother_id' => $mother->id,
            'delivery_id' => $delivery->id,
            'birth_date' => $birth->toDateString(),
            'created_at' => now(),
        ]);
        app(ScheduleGenerator::class)->forBaby($baby->fresh(['mother', 'delivery']));

        $vaccines = ScheduleItem::query()->where('baby_id', $baby->id)->where('event_type', ScheduleEventType::VaccineDose)->get();
        $this->assertTrue($vaccines->isNotEmpty());
        $this->assertTrue($vaccines->every(fn (ScheduleItem $item) => $item->status === ScheduleItemStatus::Cancelled && $item->cancel_reason === ScheduleCancelReason::PastCatchUpAge));
        $this->assertFalse($vaccines->contains(fn (ScheduleItem $item) => $item->status === ScheduleItemStatus::Missed));
    }

    public function test_mother_registered_at_thirty_nine_weeks_gets_one_anc_item_due_today(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 200 031',
            'pregnancy' => ['lmp_date' => Today::date()->subDays(274)->toDateString()],
        ]);
        $anc = ScheduleItem::query()->where('mother_id', $mother->id)->where('event_type', ScheduleEventType::AncContact)->open()->get();
        $this->assertCount(1, $anc);
        $this->assertSame(ScheduleItemStatus::Due, $anc->first()->status);
        $this->assertTrue(Today::parse($anc->first()->window_start)->lte(Today::date()));
        $this->assertTrue(Today::parse($anc->first()->window_end)->gte(Today::date()));
    }

    public function test_early_loss_creates_postnatal_items_without_reminders_when_setting_is_true_and_none_when_false(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 200 032']);
        app(PregnancyService::class)->changeStatus($mother->activePregnancy, PregnancyStatus::EndedEarly, 'miscarriage', Today::date()->toDateString());
        $pnc = ScheduleItem::query()->where('mother_id', $mother->id)->where('applies_to', ScheduleAppliesTo::PostnatalMother)->get();
        $this->assertGreaterThan(0, $pnc->count());
        $this->assertTrue($pnc->every(fn (ScheduleItem $item) => $item->send_reminder === false));

        Settings::set('schedule.pnc_after_early_loss', false);
        $second = $this->registerMother($admin, $clinic, ['first_name' => 'NoPnc', 'phone' => '0912 200 033']);
        app(PregnancyService::class)->changeStatus($second->activePregnancy, PregnancyStatus::EndedEarly, 'miscarriage', Today::date()->toDateString());
        $this->assertSame(0, ScheduleItem::query()->where('mother_id', $second->id)->where('applies_to', ScheduleAppliesTo::PostnatalMother)->count());
    }

    public function test_each_role_has_one_allowed_and_one_denied_schedule_action(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $lead = $this->makeStaff(RoleName::ClinicalLead);
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $clerk = $this->makeStaff(RoleName::DataClerk, [], $clinic);
        $partner = $this->makeStaff(RoleName::PartnerViewer);
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 200 034', 'primary_midwife_id' => $midwife->id]);
        $item = ScheduleItem::query()->where('mother_id', $mother->id)->open()->firstOrFail();

        $this->assertTrue($admin->can('viewAny', ScheduleItem::class));
        $this->assertFalse($admin->can('cancel', $item));
        $this->assertTrue($lead->can('pending', ScheduleItem::class));
        $this->assertTrue($supervisor->can('cancel', $item));
        $this->assertTrue($midwife->can('record', $item));
        $this->assertFalse($midwife->can('cancel', $item));
        $this->assertTrue($clerk->can('viewAny', ScheduleItem::class));
        $this->assertFalse($partner->can('viewAny', ScheduleItem::class));
    }
}
