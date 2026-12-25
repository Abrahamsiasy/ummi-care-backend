<?php

namespace Tests\Feature\Sms;

use App\Contracts\SmsGateway;
use App\Enums\ConsentType;
use App\Enums\ContentStatus;
use App\Enums\DangerSignAppliesTo;
use App\Enums\RoleName;
use App\Enums\ScheduleItemStatus;
use App\Enums\SmsStatus;
use App\Enums\SmsType;
use App\Models\AuditLog;
use App\Models\DangerSign;
use App\Models\MessageTemplate;
use App\Models\ScheduleItem;
use App\Models\SmsMessage;
use App\Models\User;
use App\Models\WeeklyTip;
use App\Services\Mothers\ConsentService;
use App\Services\ScheduleService;
use App\Services\Settings;
use App\Services\SmsDispatchService;
use App\Services\SmsService;
use App\Services\VisitService;
use App\Sms\Gateways\FakeSmsGateway;
use App\Sms\Gateways\LogSmsGateway;
use App\Support\Today;

class SmsAcceptanceTest extends SmsTestCase
{
    public function test_disabled_sms_creates_skipped_rows_and_never_calls_the_gateway(): void
    {
        $this->insideWindow();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 800 001']);

        $welcome = SmsMessage::query()->where('mother_id', $mother->id)->where('message_type', SmsType::RegistrationWelcome)->first();
        $this->assertNotNull($welcome);
        $this->assertSame(SmsStatus::Skipped, $welcome->status);
        $this->assertSame('sms_disabled', $welcome->skip_reason);

        app(SmsDispatchService::class)->dispatchDue();
        $this->assertSame([], $this->fakeGateway()->sent);
    }

    public function test_reminder_is_queued_n_days_before_due_date_and_job_is_idempotent(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 800 002']);
        $item = ScheduleItem::query()->where('mother_id', $mother->id)->where('send_reminder', true)->orderBy('due_date')->firstOrFail();
        $item->update([
            'due_date' => Today::date()->addDays(2)->toDateString(),
            'status' => ScheduleItemStatus::Upcoming,
        ]);

        $this->artisan('sms:queue-reminders')->assertSuccessful();
        $this->artisan('sms:queue-reminders')->assertSuccessful();

        $this->assertSame(1, SmsMessage::query()->where('dedupe_key', 'reminder:'.$item->id.':2')->count());
        $message = SmsMessage::query()->where('dedupe_key', 'reminder:'.$item->id.':2')->first();
        $this->assertSame(SmsStatus::Queued, $message->status);
    }

    public function test_no_message_is_sent_without_sms_consent_and_withdrawing_cancels_queued(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 800 003',
            'consents' => [
                [
                    'consent_type' => 'data_storage',
                    'granted' => true,
                    'method' => 'verbal_witnessed',
                    'witnessed_by' => $admin->id,
                    'language_code' => 'en',
                ],
                [
                    'consent_type' => 'sms',
                    'granted' => false,
                    'method' => 'verbal_witnessed',
                    'witnessed_by' => $admin->id,
                    'language_code' => 'en',
                ],
            ],
        ]);

        $welcome = SmsMessage::query()->where('mother_id', $mother->id)->where('message_type', SmsType::RegistrationWelcome)->first();
        $this->assertSame(SmsStatus::Skipped, $welcome->status);
        $this->assertSame('no_consent', $welcome->skip_reason);

        $consented = $this->registerMother($admin, $clinic, ['first_name' => 'Mary', 'phone' => '0912 800 004']);
        $queued = SmsMessage::query()->where('mother_id', $consented->id)->where('status', SmsStatus::Queued)->first();
        $this->assertNotNull($queued);

        app(ConsentService::class)->withdraw($consented, ConsentType::Sms, 'Changed mind', $admin);
        $this->assertSame(SmsStatus::Cancelled, $queued->fresh()->status);

        app(SmsDispatchService::class)->dispatchDue();
        $this->assertSame([], $this->fakeGateway()->sent);
    }

    public function test_message_created_at_21_00_is_scheduled_for_the_next_morning_window(): void
    {
        $this->freezeDisplay('2026-12-25 21:00:00');
        $this->enableSms();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 800 005']);

        $welcome = SmsMessage::query()->where('mother_id', $mother->id)->where('message_type', SmsType::RegistrationWelcome)->first();
        $this->assertSame(SmsStatus::Queued, $welcome->status);
        $local = $welcome->scheduled_for->timezone(config('app.display_timezone'));
        $this->assertSame('2026-12-26', $local->toDateString());
        $this->assertSame('08:00', $local->format('H:i'));
    }

    public function test_completed_or_cancelled_item_reminder_is_skipped_as_item_no_longer_open(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 800 006']);
        $item = ScheduleItem::query()->where('mother_id', $mother->id)->where('send_reminder', true)->orderBy('due_date')->firstOrFail();
        $item->update([
            'due_date' => Today::date()->addDays(2)->toDateString(),
            'status' => ScheduleItemStatus::Upcoming,
        ]);
        $this->artisan('sms:queue-reminders')->assertSuccessful();
        $message = SmsMessage::query()->where('dedupe_key', 'reminder:'.$item->id.':2')->firstOrFail();
        $this->assertSame(SmsStatus::Queued, $message->status);

        $item->update(['status' => ScheduleItemStatus::Completed]);
        app(SmsDispatchService::class)->dispatchDue();

        $this->assertSame(SmsStatus::Skipped, $message->fresh()->status);
        $this->assertSame('item_no_longer_open', $message->fresh()->skip_reason);
        $this->assertFalse(collect($this->fakeGateway()->sent)->contains(fn ($row) => $row['reference'] === $message->uuid));
    }

    public function test_schedule_item_missed_queues_one_missed_visit_message_after_configured_days(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 800 007']);
        $item = ScheduleItem::query()->where('mother_id', $mother->id)->where('send_reminder', true)->orderBy('due_date')->firstOrFail();
        $item->update([
            'status' => ScheduleItemStatus::Due,
            'window_start' => Today::date()->subDays(10)->toDateString(),
            'window_end' => Today::date()->subDays(2)->toDateString(),
            'due_date' => Today::date()->subDays(5)->toDateString(),
        ]);

        app(ScheduleService::class)->refreshStatuses();

        $this->assertSame(1, SmsMessage::query()->where('dedupe_key', 'missed:'.$item->id)->count());
        $message = SmsMessage::query()->where('dedupe_key', 'missed:'.$item->id)->first();
        $this->assertSame(SmsType::MissedVisit, $message->message_type);
        $this->assertContains($message->status, [SmsStatus::Queued, SmsStatus::Skipped]);
    }

    public function test_weekly_tips_match_week_and_language_and_missing_approved_tip_creates_nothing(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 800 008',
            'pregnancy' => ['lmp_date' => Today::date()->subWeeks(20)->toDateString()],
        ]);
        $week = app(SmsService::class)->pregnancyWeek($mother->activePregnancy);

        app(SmsService::class)->queueWeeklyTips();
        $tip = SmsMessage::query()->where('dedupe_key', 'tip:'.$mother->id.':pregnancy:'.$week)->first();
        $this->assertNotNull($tip);
        $this->assertSame('en', $tip->language_code);
        $this->assertSame(SmsStatus::Queued, $tip->status);

        WeeklyTip::query()->update(['status' => ContentStatus::Draft]);
        SmsMessage::query()->where('message_type', SmsType::WeeklyTip)->delete();
        $created = app(SmsService::class)->queueWeeklyTips();
        $this->assertSame(0, $created);
        $this->assertSame(0, SmsMessage::query()->where('message_type', SmsType::WeeklyTip)->count());
    }

    public function test_shared_phone_mother_gets_generic_template_without_her_name(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, [
            'phone' => '0912 800 009',
            'phone_owner' => 'partner',
            'first_name' => 'Asha',
        ]);

        $welcome = SmsMessage::query()->where('mother_id', $mother->id)->where('message_type', SmsType::RegistrationWelcome)->first();
        $this->assertSame(SmsStatus::Queued, $welcome->status);
        $this->assertStringNotContainsString('Asha', $welcome->body);
        $this->assertSame('registration_welcome_generic', $welcome->template->key->value);
    }

    public function test_daily_limit_skips_extra_messages(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $this->approveSmsContent();
        Settings::set('sms.max_per_mother_per_day', 2);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 800 010']);
        $sms = app(SmsService::class);

        $sms->queue($mother, SmsType::VisitReminder, 'limit-1');
        $sms->queue($mother, SmsType::VisitReminder, 'limit-2');
        $third = $sms->queue($mother, SmsType::VisitReminder, 'limit-3');

        $this->assertSame(SmsStatus::Skipped, $third->status);
        $this->assertSame('daily_limit', $third->skip_reason);
    }

    public function test_gateway_failure_retries_three_times_then_failed_and_receipt_sets_delivered(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 800 011']);
        $message = SmsMessage::query()->where('mother_id', $mother->id)->where('status', SmsStatus::Queued)->firstOrFail();

        $this->fakeGateway()->failNext(4);
        $dispatch = app(SmsDispatchService::class);
        $dispatch->send($message->fresh());
        $this->assertSame(SmsStatus::Queued, $message->fresh()->status);
        $this->assertSame(1, $message->fresh()->attempts);

        foreach ([10, 30, 120] as $index => $delay) {
            $this->travel($delay + 1)->minutes();
            $this->insideWindowKeepDate();
            $dispatch->send($message->fresh());
        }

        $this->assertSame(SmsStatus::Failed, $message->fresh()->status);
        $this->assertSame(4, $message->fresh()->attempts);

        $this->fakeGateway()->failTimes = 0;
        $okMother = $this->registerMother($admin, $clinic, ['first_name' => 'Mary', 'phone' => '0912 800 012']);
        $ok = SmsMessage::query()->where('mother_id', $okMother->id)->where('status', SmsStatus::Queued)->firstOrFail();
        $dispatch->send($ok->fresh());
        $ok = $ok->fresh();
        $this->assertSame(SmsStatus::Sent, $ok->status);

        $this->post('/webhooks/sms/fake', [
            'status' => 'delivered',
            'provider_message_id' => $ok->provider_message_id,
            'reference' => $ok->uuid,
            'phone' => '+211912800012',
        ], ['X-Sms-Secret' => 'testing-sms-secret'])->assertOk();

        $this->assertSame(SmsStatus::Delivered, $ok->fresh()->status);
    }

    public function test_webhook_rejects_bad_signature_and_does_not_log_the_phone(): void
    {
        $this->post('/webhooks/sms/fake', [
            'status' => 'delivered',
            'phone' => '+211912800099',
            'from' => '+211912800099',
        ], ['X-Sms-Secret' => 'wrong'])->assertStatus(401);

        $this->assertStringNotContainsString('912800099', $this->smsLogContents());
        $this->assertStringNotContainsString('+211912800099', $this->smsLogContents());
    }

    public function test_switching_sms_driver_needs_no_code_change_and_log_driver_masks_phone(): void
    {
        $this->assertInstanceOf(FakeSmsGateway::class, app(SmsGateway::class));

        config(['sms.driver' => 'log']);
        $this->app->forgetInstance(SmsGateway::class);
        $this->assertInstanceOf(LogSmsGateway::class, app(SmsGateway::class));

        app(SmsGateway::class)->send('+211912345678', 'Hello', 'ref-1');
        $log = $this->smsLogContents();
        $this->assertStringContainsString('*', $log);
        $this->assertStringNotContainsString('912345678', $log);
        $this->assertStringNotContainsString('+211912345678', $log);
    }

    private function smsLogContents(): string
    {
        $files = glob(storage_path('logs/sms*.log')) ?: [];
        $contents = '';
        foreach ($files as $file) {
            $contents .= (string) file_get_contents($file);
        }

        return $contents;
    }

    public function test_inbound_stop_withdraws_consent_cancels_queued_and_queues_opt_out_confirmation(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 800 013']);
        $this->assertTrue($mother->fresh()->hasSmsConsent());
        $queued = SmsMessage::query()->where('mother_id', $mother->id)->where('status', SmsStatus::Queued)->first();
        $this->assertNotNull($queued);

        $this->post('/webhooks/sms/fake/inbound', [
            'from' => '0912 800 013',
            'text' => 'stop',
        ], ['X-Sms-Secret' => 'testing-sms-secret'])->assertOk();

        $this->assertFalse($mother->fresh()->hasSmsConsent());
        $this->assertSame(SmsStatus::Cancelled, $queued->fresh()->status);
        $this->assertSame(1, SmsMessage::query()->where('mother_id', $mother->id)->where('message_type', SmsType::OptOutConfirmation)->count());
        $confirm = SmsMessage::query()->where('mother_id', $mother->id)->where('message_type', SmsType::OptOutConfirmation)->first();
        $this->assertSame(SmsStatus::Queued, $confirm->status);
    }

    public function test_no_weekly_tip_before_week_12_or_after_stillbirth(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $early = $this->registerMother($admin, $clinic, [
            'phone' => '0912 800 014',
            'pregnancy' => ['lmp_date' => Today::date()->subWeeks(8)->toDateString()],
        ]);
        app(SmsService::class)->queueWeeklyTips();
        $this->assertSame(0, SmsMessage::query()->where('mother_id', $early->id)->where('message_type', SmsType::WeeklyTip)->count());

        $term = $this->registerTermMother($admin, $clinic, ['first_name' => 'Mary', 'phone' => '0912 800 015']);
        $this->recordDelivery($admin, $term, [
            'babies_born_count' => 1,
            'babies' => [
                ['birth_outcome' => 'stillbirth', 'sex' => 'female'],
            ],
        ]);
        app(SmsService::class)->queueWeeklyTips();
        $this->assertSame(0, SmsMessage::query()->where('mother_id', $term->id)->where('message_type', SmsType::WeeklyTip)->where('dedupe_key', 'like', 'tip:'.$term->id.':baby:%')->count());
    }

    public function test_no_baby_welcome_after_stillbirth_in_the_same_delivery(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerTermMother($admin, $clinic, ['phone' => '0912 800 016']);
        $this->recordDelivery($admin, $mother, [
            'babies_born_count' => 2,
            'babies' => [
                ['birth_outcome' => 'live_birth', 'sex' => 'male', 'birth_weight_g' => 3000, 'current_feeding_type' => 'unknown'],
                ['birth_outcome' => 'stillbirth', 'sex' => 'female'],
            ],
        ]);

        $this->assertSame(0, SmsMessage::query()->where('mother_id', $mother->id)->where('message_type', SmsType::BabyWelcome)->count());
    }

    public function test_message_log_and_manual_send_follow_role_permissions(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $this->approveSmsContent();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $supervisor = $this->supervisorAt($clinic);
        $midwife = $this->midwifeAt($clinic);
        $clerk = $this->makeStaff(RoleName::DataClerk, [], $clinic);
        $lead = User::factory()->role(RoleName::ClinicalLead)->create();
        $partner = User::factory()->role(RoleName::PartnerViewer)->create();
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 800 017']);
        $message = SmsMessage::query()->where('mother_id', $mother->id)->firstOrFail();
        $template = MessageTemplate::query()->where('status', ContentStatus::Approved)->firstOrFail();

        $this->actingAs($admin)->get(route('sms.index'))->assertOk();
        $this->actingAs($supervisor)->get(route('sms.index'))->assertOk();
        $this->actingAs($midwife)->get(route('sms.index'))->assertForbidden();
        $this->actingAs($clerk)->get(route('sms.index'))->assertForbidden();
        $this->actingAs($lead)->get(route('sms.index'))->assertForbidden();
        $this->actingAs($partner)->get(route('sms.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('sms.show', $message))->assertOk();
        $this->assertTrue(AuditLog::query()->where('auditable_type', 'sms_message')->where('action', 'viewed')->exists());

        $this->actingAs($supervisor)->post(route('mothers.sms.store', $mother), [
            'message_template_id' => $template->id,
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('mothers.sms.store', $mother), [
            'message_template_id' => $template->id,
        ])->assertForbidden();
        $this->actingAs($midwife)->post(route('mothers.sms.store', $mother), [
            'message_template_id' => $template->id,
        ])->assertForbidden();

        $this->actingAs($midwife)->get(route('mothers.show', [$mother, 'tab' => 'messages']))->assertOk()->assertSee(__('sms.messages'));
    }

    public function test_emergency_sms_goes_to_clinic_supervisors_when_enabled(): void
    {
        $this->insideWindow();
        $this->enableSms();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $supervisor = $this->supervisorAt($clinic);
        $supervisor->update(['phone' => '0912 800 018']);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 800 019']);
        $sign = DangerSign::query()->where('code', 'vaginal_bleeding')->firstOrFail();

        app(VisitService::class)->record($this->ancPayload($mother, $midwife, [
            'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::Pregnancy, [$sign->id]),
            'referral_skip_reason' => 'Family arranging transport',
        ]), $midwife);

        $texts = collect($this->fakeGateway()->sent)->pluck('text');
        $this->assertTrue($texts->contains(fn ($text) => str_contains($text, 'emergency sign recorded for mother') && str_contains($text, 'Please open the app.')));
        $this->assertSame(0, SmsMessage::query()->where('body', 'like', '%emergency sign%')->count());
    }

    private function insideWindowKeepDate(): void
    {
        $timezone = (string) config('app.display_timezone', 'Africa/Juba');
        $now = now()->timezone($timezone);
        if ($now->format('H:i') < '08:00' || $now->format('H:i') >= '19:00') {
            $this->freezeDisplay($now->toDateString().' 10:00:00');
        }
    }
}
