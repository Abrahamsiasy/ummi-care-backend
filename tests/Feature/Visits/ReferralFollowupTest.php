<?php

namespace Tests\Feature\Visits;

use App\Enums\FollowupStatus;
use App\Enums\ReferralStatus;
use App\Enums\ScheduleItemStatus;
use App\Events\ScheduleItemMissed;
use App\Exceptions\DomainException;
use App\Listeners\OpenMissedVisitFollowup;
use App\Models\MissedVisitFollowup;
use App\Models\MissedVisitReason;
use App\Models\ReferralReason;
use App\Notifications\FollowupUnreachableNotification;
use App\Notifications\MissedVisitFollowupNotification;
use App\Notifications\ReferralOverdueNotification;
use App\Services\FollowupService;
use App\Services\Mothers\MotherAssignmentService;
use App\Services\Mothers\MotherService;
use App\Services\ReferralService;
use App\Services\VisitService;
use App\Support\Today;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

class ReferralFollowupTest extends VisitTestCase
{
    public function test_referral_needs_a_destination_and_a_reason(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 720 001']);
        $reason = ReferralReason::query()->where('code', 'danger_sign')->firstOrFail();

        try {
            app(ReferralService::class)->create($mother, ['referral_reason_id' => $reason->id], $midwife);
            $this->fail('A referral without a destination should fail');
        } catch (DomainException $e) {
            $this->assertSame(__('visits.referral_destination_required'), $e->getMessage());
        }

        $this->expectException(DomainException::class);
        app(ReferralService::class)->create($mother, ['to_other_text' => 'Juba Teaching Hospital'], $midwife);
    }

    public function test_default_follow_up_dates_follow_urgency(): void
    {
        Today::freeze('2026-12-25');
        Carbon::setTestNow(Carbon::parse('2026-12-25 09:00:00', 'Africa/Juba')->utc());

        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 720 002']);
        $reason = ReferralReason::query()->where('code', 'danger_sign')->firstOrFail();
        $service = app(ReferralService::class);

        $emergency = $service->create($mother, ['to_other_text' => 'Hospital', 'referral_reason_id' => $reason->id, 'urgency' => 'emergency'], $midwife);
        $urgent = $service->create($mother, ['to_other_text' => 'Hospital', 'referral_reason_id' => $reason->id, 'urgency' => 'urgent'], $midwife);
        $routine = $service->create($mother, ['to_other_text' => 'Hospital', 'referral_reason_id' => $reason->id, 'urgency' => 'routine'], $midwife);

        $this->assertSame('2026-12-25', $emergency->follow_up_due_date->toDateString());
        $this->assertSame('2026-12-26', $urgent->follow_up_due_date->toDateString());
        $this->assertSame('2027-01-01', $routine->follow_up_due_date->toDateString());

        Today::unfreeze();
        Carbon::setTestNow();
    }

    public function test_arrived_then_outcome_closes_and_arrived_cannot_return_to_referred(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 720 003']);
        $reason = ReferralReason::query()->where('code', 'danger_sign')->firstOrFail();
        $referral = app(ReferralService::class)->create($mother, [
            'to_other_text' => 'Hospital',
            'referral_reason_id' => $reason->id,
        ], $midwife);

        $arrived = app(ReferralService::class)->updateStatus($referral, [
            'status' => 'arrived',
            'confirmed_at' => now()->toDateTimeString(),
        ], $midwife);
        $this->assertSame(ReferralStatus::Arrived, $arrived->status);
        $this->assertNull($arrived->closed_at);

        $closed = app(ReferralService::class)->updateStatus($arrived, [
            'status' => 'arrived',
            'outcome' => 'treated_discharged',
        ], $midwife);
        $this->assertNotNull($closed->closed_at);

        $this->expectException(DomainException::class);
        app(ReferralService::class)->updateStatus($closed, ['status' => 'referred'], $midwife);
    }

    public function test_overdue_job_notifies_the_midwife_once_a_day_at_most_three_times(): void
    {
        Today::freeze('2026-12-25');
        Carbon::setTestNow(Carbon::parse('2026-12-25 09:00:00', 'Africa/Juba')->utc());

        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 720 004']);
        $reason = ReferralReason::query()->where('code', 'danger_sign')->firstOrFail();
        $referral = app(ReferralService::class)->create($mother, [
            'to_other_text' => 'Hospital',
            'referral_reason_id' => $reason->id,
            'urgency' => 'emergency',
        ], $midwife);
        $referral->update(['follow_up_due_date' => '2026-12-24']);

        $service = app(ReferralService::class);
        $this->assertSame(1, $service->checkOverdue());
        $this->assertSame(0, $service->checkOverdue());

        Today::freeze('2026-12-26');
        Carbon::setTestNow(Carbon::parse('2026-12-26 09:00:00', 'Africa/Juba')->utc());
        $this->assertSame(1, $service->checkOverdue());

        Today::freeze('2026-12-27');
        Carbon::setTestNow(Carbon::parse('2026-12-27 09:00:00', 'Africa/Juba')->utc());
        $this->assertSame(1, $service->checkOverdue());

        Today::freeze('2026-12-28');
        Carbon::setTestNow(Carbon::parse('2026-12-28 09:00:00', 'Africa/Juba')->utc());
        $this->assertSame(0, $service->checkOverdue());

        $this->assertSame(3, $midwife->notifications()->where('type', ReferralOverdueNotification::class)->count());

        Today::unfreeze();
        Carbon::setTestNow();
    }

    public function test_schedule_item_missed_creates_one_follow_up_and_notifies_assigned_midwives(): void
    {
        Notification::fake();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $other = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 720 005']);
        app(MotherAssignmentService::class)->assign($mother, $other, $admin);
        $this->generatePregnancySchedule($mother);
        $item = $this->dueAncItem($mother);
        $item->update(['status' => ScheduleItemStatus::Missed, 'missed_on' => now()->toDateString()]);

        app(OpenMissedVisitFollowup::class)->handle(new ScheduleItemMissed($item->id));
        app(OpenMissedVisitFollowup::class)->handle(new ScheduleItemMissed($item->id));

        $this->assertSame(1, MissedVisitFollowup::query()->where('schedule_item_id', $item->id)->count());
        $followup = MissedVisitFollowup::query()->where('schedule_item_id', $item->id)->first();
        $this->assertSame($midwife->id, $followup->assigned_to);
        Notification::assertSentTo($midwife, MissedVisitFollowupNotification::class);
        Notification::assertSentTo($other, MissedVisitFollowupNotification::class);
    }

    public function test_completing_a_missed_item_late_resolves_the_follow_up(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 720 006']);
        $this->generatePregnancySchedule($mother);
        $item = $this->dueAncItem($mother);
        $item->update([
            'status' => ScheduleItemStatus::Missed,
            'window_start' => now()->subDays(10)->toDateString(),
            'window_end' => now()->subDays(3)->toDateString(),
            'due_date' => now()->subDays(7)->toDateString(),
            'missed_on' => now()->subDays(2)->toDateString(),
        ]);
        app(OpenMissedVisitFollowup::class)->handle(new ScheduleItemMissed($item->id));

        app(VisitService::class)->record($this->ancPayload($mother, $midwife, ['schedule_item_id' => $item->id]), $midwife);

        $this->assertSame(ScheduleItemStatus::Completed, $item->fresh()->status);
        $this->assertSame(FollowupStatus::Resolved, MissedVisitFollowup::query()->where('schedule_item_id', $item->id)->first()->status);
    }

    public function test_reached_will_come_reschedules_the_item(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 720 007']);
        $this->generatePregnancySchedule($mother);
        $item = $this->dueAncItem($mother);
        $item->update(['status' => ScheduleItemStatus::Missed, 'missed_on' => now()->toDateString()]);
        app(OpenMissedVisitFollowup::class)->handle(new ScheduleItemMissed($item->id));
        $followup = MissedVisitFollowup::query()->where('schedule_item_id', $item->id)->firstOrFail();
        $reason = MissedVisitReason::query()->where('code', 'forgot')->firstOrFail();
        $newDate = now()->addDays(2)->toDateString();

        app(FollowupService::class)->recordAttempt($followup, [
            'method' => 'phone_call',
            'outcome' => 'reached_will_come',
            'missed_visit_reason_id' => $reason->id,
            'new_appointment_date' => $newDate,
        ], $midwife);

        $this->assertSame($newDate, $item->fresh()->due_date->toDateString());
        $this->assertSame('Follow-up', $item->fresh()->reschedule_reason);
    }

    public function test_three_not_reached_attempts_close_unreachable_and_notify_supervisors(): void
    {
        Notification::fake();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $supervisor = $this->supervisorAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 720 008']);
        $this->generatePregnancySchedule($mother);
        $item = $this->dueAncItem($mother);
        $item->update(['status' => ScheduleItemStatus::Missed, 'missed_on' => now()->toDateString()]);
        app(OpenMissedVisitFollowup::class)->handle(new ScheduleItemMissed($item->id));
        $followup = MissedVisitFollowup::query()->where('schedule_item_id', $item->id)->firstOrFail();

        foreach (range(1, 3) as $i) {
            app(FollowupService::class)->recordAttempt($followup->fresh(), [
                'method' => 'phone_call',
                'outcome' => 'not_reached',
            ], $midwife);
        }

        $this->assertSame(FollowupStatus::ClosedUnreachable, $followup->fresh()->status);
        Notification::assertSentTo($supervisor, FollowupUnreachableNotification::class);
    }

    public function test_wrong_number_flags_the_phone_until_it_is_edited(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 720 009']);
        $this->generatePregnancySchedule($mother);
        $item = $this->dueAncItem($mother);
        $item->update(['status' => ScheduleItemStatus::Missed, 'missed_on' => now()->toDateString()]);
        app(OpenMissedVisitFollowup::class)->handle(new ScheduleItemMissed($item->id));
        $followup = MissedVisitFollowup::query()->where('schedule_item_id', $item->id)->firstOrFail();

        app(FollowupService::class)->recordAttempt($followup, [
            'method' => 'phone_call',
            'outcome' => 'wrong_number',
        ], $midwife);
        $this->assertTrue($mother->fresh()->phone_may_be_wrong);

        app(MotherService::class)->update($mother->fresh(), ['phone' => '0912 720 099'], $admin);
        $this->assertFalse($mother->fresh()->phone_may_be_wrong);
    }
}
