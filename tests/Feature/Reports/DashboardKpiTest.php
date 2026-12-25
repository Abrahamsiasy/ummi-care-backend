<?php

namespace Tests\Feature\Reports;

use App\Enums\AttendantType;
use App\Enums\BabyStatus;
use App\Enums\BirthOutcome;
use App\Enums\DeliveryPlaceType;
use App\Enums\FollowupStatus;
use App\Enums\ReferralStatus;
use App\Enums\RoleName;
use App\Enums\ScheduleEventType;
use App\Enums\ScheduleItemStatus;
use App\Enums\SmsStatus;
use App\Models\Baby;
use App\Models\Delivery;
use App\Models\MissedVisitFollowup;
use App\Models\Referral;
use App\Models\ScheduleItem;
use App\Models\SmsMessage;
use App\Models\StaffDocument;
use App\Services\DashboardKpiService;
use App\Support\DashboardFilters;

class DashboardKpiTest extends ReportTestCase
{
    public function test_mothers_under_follow_up_counts_active_mothers_with_pregnancy_or_living_baby(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $this->motherAt($clinic, $admin);
        $inactive = $this->motherAt($clinic, $admin, ['status' => 'inactive']);
        $inactive->pregnancies()->update(['status' => 'ended_early']);

        $cards = $this->cards($admin);
        $this->assertSame(1, $cards['mothers_under_follow_up']);
    }

    public function test_new_registrations_counts_mothers_registered_in_the_period(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $this->motherAt($clinic, $admin, ['registration_date' => now()->toDateString()]);
        $this->motherAt($clinic, $admin, ['registration_date' => now()->subMonths(2)->toDateString()]);

        $this->assertSame(1, $this->cards($admin)['new_registrations']);
    }

    public function test_first_trimester_share_uses_gestation_weeks_under_13(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $this->motherAt($clinic, $admin, [], ['gestation_weeks_at_registration' => 10]);
        $this->motherAt($clinic, $admin, [], ['gestation_weeks_at_registration' => 20]);

        $cards = $this->cards($admin);
        $this->assertSame(2, $cards['new_pregnancies']);
        $this->assertSame(1, $cards['first_trimester_count']);
        $this->assertSame(50.0, $cards['first_trimester_share']);
    }

    public function test_visits_due_this_week_and_missed_open_come_from_schedule_items(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $mother = $this->motherAt($clinic, $admin);

        ScheduleItem::factory()->create([
            'mother_id' => $mother->id,
            'subject_id' => $mother->id,
            'status' => ScheduleItemStatus::Due,
            'window_start' => now()->toDateString(),
            'window_end' => now()->addDays(2)->toDateString(),
            'due_date' => now()->toDateString(),
        ]);
        ScheduleItem::factory()->create([
            'mother_id' => $mother->id,
            'subject_id' => $mother->id,
            'status' => ScheduleItemStatus::Missed,
            'window_start' => now()->subDays(10)->toDateString(),
            'window_end' => now()->subDays(3)->toDateString(),
            'due_date' => now()->subDays(8)->toDateString(),
            'missed_on' => now()->subDays(2)->toDateString(),
        ]);

        $cards = $this->cards($admin);
        $this->assertSame(1, $cards['visits_due_this_week']);
        $this->assertSame(1, $cards['visits_missed_open']);
    }

    public function test_on_time_visit_rate_divides_on_time_completions_by_windows_ended_in_period(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $mother = $this->motherAt($clinic, $admin);

        ScheduleItem::factory()->create([
            'mother_id' => $mother->id,
            'subject_id' => $mother->id,
            'status' => ScheduleItemStatus::Completed,
            'completed_late' => false,
            'window_end' => now()->toDateString(),
            'completed_on' => now()->toDateString(),
        ]);
        ScheduleItem::factory()->create([
            'mother_id' => $mother->id,
            'subject_id' => $mother->id,
            'status' => ScheduleItemStatus::Completed,
            'completed_late' => true,
            'window_end' => now()->toDateString(),
            'completed_on' => now()->toDateString(),
        ]);

        $cards = $this->cards($admin);
        $this->assertSame(2, $cards['windows_ended']);
        $this->assertSame(1, $cards['on_time_visits']);
        $this->assertSame(50.0, $cards['on_time_visit_rate']);
    }

    public function test_high_risk_mothers_counts_is_high_risk(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $this->motherAt($clinic, $admin, ['is_high_risk' => true]);
        $this->motherAt($clinic, $admin, ['is_high_risk' => false]);

        $this->assertSame(1, $this->cards($admin)['high_risk_mothers']);
    }

    public function test_deliveries_split_by_place_and_attendant(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $mother = $this->motherAt($clinic, $admin);
        $pregnancy = $mother->pregnancies()->first();

        Delivery::factory()->create([
            'mother_id' => $mother->id,
            'pregnancy_id' => $pregnancy->id,
            'place_type' => DeliveryPlaceType::Facility,
            'attendant_type' => AttendantType::ProjectMidwife,
            'recorded_by' => $admin->id,
        ]);
        Delivery::factory()->create([
            'mother_id' => $mother->id,
            'pregnancy_id' => $pregnancy->id,
            'place_type' => DeliveryPlaceType::OnTheWay,
            'attendant_type' => AttendantType::Unknown,
            'recorded_by' => $admin->id,
        ]);
        Delivery::factory()->create([
            'mother_id' => $mother->id,
            'pregnancy_id' => $pregnancy->id,
            'place_type' => DeliveryPlaceType::Home,
            'attendant_type' => AttendantType::FamilyMember,
            'recorded_by' => $admin->id,
        ]);

        $cards = $this->cards($admin);
        $this->assertSame(3, $cards['deliveries']);
        $this->assertSame(1, $cards['deliveries_facility']);
        $this->assertSame(1, $cards['deliveries_home']);
        $this->assertSame(1, $cards['deliveries_other']);
        $this->assertSame(1, $cards['deliveries_skilled']);
        $this->assertSame(1, $cards['deliveries_not_skilled']);
        $this->assertSame(1, $cards['deliveries_unknown_attendant']);
    }

    public function test_babies_under_follow_up_and_overdue_vaccine_doses(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $mother = $this->motherAt($clinic, $admin);
        $pregnancy = $mother->pregnancies()->first();
        $delivery = Delivery::factory()->create([
            'mother_id' => $mother->id,
            'pregnancy_id' => $pregnancy->id,
            'recorded_by' => $admin->id,
        ]);
        Baby::factory()->create([
            'mother_id' => $mother->id,
            'delivery_id' => $delivery->id,
            'birth_outcome' => BirthOutcome::LiveBirth,
            'status' => BabyStatus::Alive,
        ]);
        ScheduleItem::factory()->create([
            'mother_id' => $mother->id,
            'subject_id' => $mother->id,
            'event_type' => ScheduleEventType::VaccineDose,
            'status' => ScheduleItemStatus::Missed,
            'missed_on' => now()->toDateString(),
        ]);

        $cards = $this->cards($admin);
        $this->assertSame(1, $cards['babies_under_follow_up']);
        $this->assertSame(1, $cards['vaccine_doses_overdue']);
    }

    public function test_open_and_overdue_referrals_and_open_followups(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $mother = $this->motherAt($clinic, $admin);

        Referral::factory()->create([
            'mother_id' => $mother->id,
            'subject_id' => $mother->id,
            'status' => ReferralStatus::Referred,
            'follow_up_due_date' => now()->addDays(3)->toDateString(),
            'referred_by' => $admin->id,
        ]);
        Referral::factory()->create([
            'mother_id' => $mother->id,
            'subject_id' => $mother->id,
            'status' => ReferralStatus::Referred,
            'follow_up_due_date' => now()->subDay()->toDateString(),
            'referred_by' => $admin->id,
        ]);
        $item = ScheduleItem::factory()->create([
            'mother_id' => $mother->id,
            'subject_id' => $mother->id,
        ]);
        MissedVisitFollowup::factory()->create([
            'mother_id' => $mother->id,
            'schedule_item_id' => $item->id,
            'assigned_to' => $admin->id,
            'status' => FollowupStatus::Open,
        ]);

        $cards = $this->cards($admin);
        $this->assertSame(2, $cards['open_referrals']);
        $this->assertSame(1, $cards['overdue_referrals']);
        $this->assertSame(1, $cards['open_followups']);
    }

    public function test_sms_sent_delivered_failed_and_cost(): void
    {
        $admin = $this->admin();
        $clinic = $this->clinic();
        $mother = $this->motherAt($clinic, $admin);

        SmsMessage::factory()->create(['mother_id' => $mother->id, 'status' => SmsStatus::Sent, 'cost' => 1.5]);
        SmsMessage::factory()->create(['mother_id' => $mother->id, 'status' => SmsStatus::Delivered, 'cost' => 2]);
        SmsMessage::factory()->create(['mother_id' => $mother->id, 'status' => SmsStatus::Failed, 'cost' => 0]);

        $cards = $this->cards($admin);
        $this->assertSame(2, $cards['sms_sent']);
        $this->assertSame(1, $cards['sms_delivered']);
        $this->assertSame(1, $cards['sms_failed']);
        $this->assertSame('3.5000', $cards['sms_cost']);
    }

    public function test_staff_documents_expiring_in_60_days(): void
    {
        $admin = $this->admin();
        $staff = $this->makeStaff(RoleName::Midwife);
        StaffDocument::factory()->create([
            'staff_profile_id' => $staff->staffProfile->id,
            'expiry_date' => now()->addDays(20)->toDateString(),
        ]);
        StaffDocument::factory()->create([
            'staff_profile_id' => $staff->staffProfile->id,
            'expiry_date' => now()->addDays(90)->toDateString(),
        ]);

        $this->assertSame(1, $this->cards($admin)['staff_documents_expiring']);
    }

    /**
     * @return array<string, mixed>
     */
    private function cards($user): array
    {
        return app(DashboardKpiService::class)->compute($user, DashboardFilters::fromRequest(request()));
    }
}
