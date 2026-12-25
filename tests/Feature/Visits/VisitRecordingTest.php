<?php

namespace Tests\Feature\Visits;

use App\Enums\DangerSignAppliesTo;
use App\Enums\PregnancyStatus;
use App\Enums\ScheduleItemStatus;
use App\Exceptions\DomainException;
use App\Models\Visit;
use App\Services\Babies\DeliveryService;
use App\Services\Mothers\PregnancyService;
use App\Services\ScheduleGenerator;
use App\Services\VisitService;
use Illuminate\Support\Str;

class VisitRecordingTest extends VisitTestCase
{
    public function test_anc_without_active_pregnancy_fails_and_pnc_needs_delivered_pregnancy(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912 700 001',
        ]);
        app(PregnancyService::class)->changeStatus(
            $mother->activePregnancy,
            PregnancyStatus::EndedEarly,
            'miscarriage',
            now()->toDateString(),
        );

        $this->expectException(DomainException::class);
        app(VisitService::class)->record($this->ancPayload($mother->fresh(), $midwife), $midwife);
    }

    public function test_pnc_visit_needs_a_delivered_pregnancy(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 700 002']);

        $this->expectException(DomainException::class);
        app(VisitService::class)->record([
            'visit_type' => 'pnc_mother',
            'mother_id' => $mother->id,
            'visit_date' => now()->toDateString(),
            'location_type' => 'home',
            'performed_by_user_id' => $midwife->id,
            'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::PostnatalMother),
        ], $midwife);
    }

    public function test_visit_date_in_the_future_or_before_registration_fails_and_baby_visit_before_birth_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 700 003']);

        try {
            app(VisitService::class)->record($this->ancPayload($mother, $midwife, ['visit_date' => now()->addDay()->toDateString()]), $midwife);
            $this->fail('Future date should fail');
        } catch (DomainException $e) {
            $this->assertSame(__('visits.date_in_future'), $e->getMessage());
        }

        try {
            app(VisitService::class)->record($this->ancPayload($mother, $midwife, ['visit_date' => now()->subYear()->toDateString()]), $midwife);
            $this->fail('Date before registration should fail');
        } catch (DomainException $e) {
            $this->assertSame(__('visits.date_before_registration'), $e->getMessage());
        }

        $term = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 700 004', 'confirm_not_duplicate' => true, 'first_name' => 'Nyibol']);
        $term->update(['registration_date' => now()->subDays(10)->toDateString()]);
        $delivery = $this->recordDelivery($midwife, $term->fresh());
        $baby = $delivery->babies()->first();

        $this->expectException(DomainException::class);
        app(VisitService::class)->record([
            'visit_type' => 'baby_checkup',
            'mother_id' => $term->id,
            'baby_id' => $baby->id,
            'visit_date' => $baby->birth_date->copy()->subDay()->toDateString(),
            'location_type' => 'home',
            'performed_by_user_id' => $midwife->id,
            'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::Newborn),
            'baby_checkup' => ['feeding_type' => 'exclusive_breastfeeding'],
        ], $midwife);
    }

    public function test_diastolic_higher_than_systolic_fails_and_systolic_300_fails_the_range(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 700 005']);

        try {
            app(VisitService::class)->record($this->ancPayload($mother, $midwife, ['anc' => ['bp_systolic' => 120, 'bp_diastolic' => 130]]), $midwife);
            $this->fail('Diastolic higher than systolic should fail');
        } catch (DomainException $e) {
            $this->assertSame(__('visits.bp_diastolic_lower'), $e->getMessage());
        }

        $this->expectException(DomainException::class);
        app(VisitService::class)->record($this->ancPayload($mother, $midwife, ['anc' => ['bp_systolic' => 300, 'bp_diastolic' => 80]]), $midwife);
    }

    public function test_two_fetal_observations_are_accepted_for_twins_and_a_third_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912 700 006',
            'pregnancy' => ['lmp_date' => now()->subWeeks(20)->toDateString(), 'fetuses_count' => 2],
        ]);
        $mother->activePregnancy->update(['fetuses_count' => 2]);

        $visit = app(VisitService::class)->record($this->ancPayload($mother->fresh(['activePregnancy']), $midwife, [
            'fetal_observations' => [
                ['fetus_number' => 1, 'heart_rate_bpm' => 140],
                ['fetus_number' => 2, 'heart_rate_bpm' => 138],
            ],
        ]), $midwife);
        $this->assertCount(2, $visit->ancDetail->fetalObservations);

        $this->expectException(DomainException::class);
        app(VisitService::class)->record($this->ancPayload($mother->fresh(['activePregnancy']), $midwife, [
            'visit_date' => now()->subDay()->toDateString(),
            'fetal_observations' => [
                ['fetus_number' => 1],
                ['fetus_number' => 2],
                ['fetus_number' => 3],
            ],
        ]), $midwife);
    }

    public function test_anc_visit_computes_gestation_weeks_from_the_edd(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 700 007']);
        $visit = app(VisitService::class)->record($this->ancPayload($mother, $midwife), $midwife);

        $start = $mother->activePregnancy->edd_date->copy()->subDays(280);
        $expected = intdiv(max(0, (int) $start->diffInDays(now()->startOfDay(), false)), 7);
        $this->assertSame($expected, $visit->gestation_weeks);
    }

    public function test_saving_an_anc_visit_completes_the_matching_schedule_item(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 700 008']);
        $this->generatePregnancySchedule($mother);
        $item = $this->dueAncItem($mother);
        $this->assertNotNull($item);
        $this->markDue($item);

        $visit = app(VisitService::class)->record($this->ancPayload($mother, $midwife, ['schedule_item_id' => $item->id]), $midwife);

        $this->assertSame(ScheduleItemStatus::Completed, $item->fresh()->status);
        $this->assertSame($visit->id, $item->fresh()->completed_visit_id);
    }

    public function test_resending_a_visit_with_an_existing_uuid_returns_the_same_visit(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 700 009']);
        $uuid = (string) Str::uuid();
        $first = app(VisitService::class)->record($this->ancPayload($mother, $midwife, ['uuid' => $uuid]), $midwife);
        $second = app(VisitService::class)->record($this->ancPayload($mother, $midwife, ['uuid' => $uuid, 'anc' => ['bp_systolic' => 118, 'bp_diastolic' => 76]]), $midwife);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Visit::query()->where('uuid', $uuid)->count());
    }

    public function test_joint_postnatal_visit_creates_one_mother_visit_and_one_visit_per_baby_with_the_same_group_uuid(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 700 010']);
        $delivery = app(DeliveryService::class)->record($this->deliveryPayload($mother, [
            'babies_born_count' => 2,
            'babies' => [
                ['birth_outcome' => 'live_birth', 'sex' => 'male', 'birth_weight_g' => 3000, 'current_feeding_type' => 'unknown'],
                ['birth_outcome' => 'live_birth', 'sex' => 'female', 'birth_weight_g' => 2800, 'current_feeding_type' => 'unknown'],
            ],
        ]), $midwife);
        app(ScheduleGenerator::class)->forPostnatal($mother->fresh()->pregnancies()->latest('id')->first()->fresh(['mother', 'delivery']));

        $babies = $delivery->babies()->where('status', 'alive')->get();
        $visits = app(VisitService::class)->recordJointPostnatal([
            'mother_id' => $mother->id,
            'visit_date' => now()->toDateString(),
            'location_type' => 'home',
            'performed_by_user_id' => $midwife->id,
            'mother' => [
                'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::PostnatalMother),
                'pnc' => ['bp_systolic' => 118, 'bp_diastolic' => 74],
            ],
            'babies' => $babies->map(fn ($baby) => [
                'baby_id' => $baby->id,
                'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::Newborn),
                'baby_checkup' => ['feeding_type' => 'exclusive_breastfeeding'],
            ])->all(),
        ], $midwife);

        $this->assertCount(3, $visits);
        $this->assertCount(1, collect($visits)->pluck('visit_group_uuid')->unique());
        $this->assertSame(PregnancyStatus::Delivered, $mother->fresh()->pregnancies()->latest('id')->first()->status);
    }

    public function test_visit_entered_five_days_after_its_date_is_recorded_late(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912 700 011',
            'pregnancy' => ['lmp_date' => now()->subWeeks(20)->toDateString()],
        ]);
        $mother->update(['registration_date' => now()->subDays(10)->toDateString()]);

        $visit = app(VisitService::class)->record($this->ancPayload($mother->fresh(['activePregnancy']), $midwife, [
            'visit_date' => now()->subDays(5)->toDateString(),
        ]), $midwife);

        $this->assertTrue($visit->recorded_late);
    }
}
