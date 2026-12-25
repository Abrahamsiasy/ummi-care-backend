<?php

namespace Tests\Feature\Babies;

use App\Enums\MotherStatus;
use App\Enums\PregnancyStatus;
use App\Events\BabyRegistered;
use App\Events\BirthDateChanged;
use App\Events\DeliveryRecorded;
use App\Events\MotherDied;
use App\Exceptions\DomainException;
use App\Models\ComplicationType;
use App\Models\SystemSetting;
use App\Services\Access\ScopeResolver;
use App\Services\AuditLogger;
use App\Services\Babies\DeliveryService;
use App\Services\Mothers\HealthRecordService;
use App\Services\Mothers\PregnancyService;
use App\Services\Settings;
use Illuminate\Support\Facades\Event;

class DeliveryRecordTest extends BabyTestCase
{
    public function test_delivery_for_a_pregnancy_that_is_not_active_fails_except_already_delivered(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        app(PregnancyService::class)->changeStatus($mother->activePregnancy, PregnancyStatus::EndedEarly, 'miscarriage', now()->toDateString());

        $this->expectException(DomainException::class);
        $this->recordDelivery($midwife, $mother->fresh());
    }

    public function test_already_delivered_registration_can_record_a_delivery(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'pregnancy' => [
                'lmp_date' => now()->subWeeks(40)->toDateString(),
                'already_delivered' => true,
                'delivery_date' => now()->toDateString(),
            ],
        ]);

        $delivery = $this->recordDelivery($midwife, $mother, ['source' => 'mother_report']);
        $this->assertSame(PregnancyStatus::Delivered, $delivery->pregnancy->status);
    }

    public function test_a_second_delivery_for_the_same_pregnancy_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $this->recordDelivery($midwife, $mother);

        $this->expectException(DomainException::class);
        $this->recordDelivery($midwife, $mother->fresh());
    }

    public function test_babies_born_count_must_match_baby_rows(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);

        $this->expectException(DomainException::class);
        $this->recordDelivery($midwife, $mother, ['babies_born_count' => 2]);
    }

    public function test_facility_place_without_clinic_fails_and_project_midwife_without_midwife_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);

        try {
            $this->recordDelivery($midwife, $mother, ['place_type' => 'facility']);
            $this->fail('Expected facility validation');
        } catch (DomainException) {
        }

        $this->expectException(DomainException::class);
        $this->recordDelivery($midwife, $mother, ['attendant_type' => 'project_midwife']);
    }

    public function test_delivery_recorded_ten_days_late_is_marked_late(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'pregnancy' => ['lmp_date' => now()->subWeeks(40)->subDays(10)->toDateString()],
        ]);

        $delivery = $this->recordDelivery($midwife, $mother, [
            'delivery_date' => now()->subDays(10)->toDateString(),
        ]);

        $this->assertTrue($delivery->recorded_late);
    }

    public function test_saving_delivers_the_pregnancy_updates_history_and_fires_events(): void
    {
        Event::fake([DeliveryRecorded::class, BabyRegistered::class]);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);

        $delivery = $this->recordDelivery($midwife, $mother);
        $history = $mother->fresh()->obstetricHistory;

        $this->assertSame(PregnancyStatus::Delivered, $delivery->pregnancy->fresh()->status);
        $this->assertSame(1, $history->previous_pregnancies_count);
        $this->assertSame(1, $history->previous_births_count);
        $this->assertSame($delivery->delivery_date->toDateString(), $history->last_delivery_date->toDateString());
        Event::assertDispatched(DeliveryRecorded::class);
        Event::assertDispatched(BabyRegistered::class, 1);
    }

    public function test_caesarean_adds_one_to_caesarean_count(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $this->recordDelivery($midwife, $mother, ['delivery_mode' => 'caesarean']);

        $this->assertSame(1, $mother->fresh()->obstetricHistory->caesarean_count);
    }

    public function test_mother_died_sets_deceased_and_requires_caregiver_for_each_live_baby(): void
    {
        Event::fake([MotherDied::class]);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);

        try {
            $this->recordDelivery($midwife, $mother, [
                'mother_outcome' => 'died',
                'mother_death_date' => now()->toDateString(),
            ]);
            $this->fail('Expected caregiver validation');
        } catch (DomainException) {
        }

        $this->recordDelivery($midwife, $mother->fresh(), [
            'mother_outcome' => 'died',
            'mother_death_date' => now()->toDateString(),
            'babies' => [[
                'birth_outcome' => 'live_birth',
                'sex' => 'female',
                'current_feeding_type' => 'unknown',
                'caregiver_name' => 'Mary',
                'caregiver_relationship' => 'aunt',
            ]],
        ]);

        $this->assertSame(MotherStatus::Deceased, $mother->fresh()->status);
        Event::assertDispatched(MotherDied::class);
    }

    public function test_changing_delivery_date_updates_baby_birth_dates_and_fires_event(): void
    {
        Event::fake([BirthDateChanged::class]);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $delivery = $this->recordDelivery($midwife, $mother);
        $newDate = now()->subDay()->toDateString();

        app(DeliveryService::class)->update($delivery, ['delivery_date' => $newDate], $midwife);

        $this->assertSame($newDate, $delivery->babies()->first()->fresh()->birth_date->toDateString());
        Event::assertDispatched(BirthDateChanged::class);
    }

    public function test_deleting_a_delivery_without_visits_reverses_history_and_reactivates_pregnancy(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $delivery = $this->recordDelivery($midwife, $mother, ['delivery_mode' => 'caesarean']);

        app(DeliveryService::class)->delete($delivery, $admin);

        $history = $mother->fresh()->obstetricHistory;
        $this->assertSame(0, $history->previous_pregnancies_count);
        $this->assertSame(0, $history->caesarean_count);
        $this->assertSame(PregnancyStatus::Active, $mother->pregnancies()->first()->fresh()->status);
    }

    public function test_delivery_with_postnatal_visits_cannot_be_deleted(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $delivery = $this->recordDelivery($midwife, $mother);

        $service = \Mockery::mock(DeliveryService::class, [
            app(HealthRecordService::class),
            app(ScopeResolver::class),
            app(AuditLogger::class),
        ])->makePartial()->shouldAllowMockingProtectedMethods();
        $service->shouldReceive('hasPostnatalOrBabyVisits')->andReturn(true);

        $this->expectException(DomainException::class);
        $service->delete($delivery, $admin);
    }

    public function test_heavy_bleeding_updates_history_and_twins_create_two_babies(): void
    {
        Event::fake([BabyRegistered::class]);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $type = ComplicationType::query()->where('code', 'heavy_bleeding_after_birth')->firstOrFail();

        $delivery = $this->recordDelivery($midwife, $mother, [
            'babies_born_count' => 2,
            'babies' => [
                ['birth_outcome' => 'live_birth', 'sex' => 'female', 'current_feeding_type' => 'unknown'],
                ['birth_outcome' => 'stillbirth', 'sex' => 'male'],
            ],
            'complications' => [['complication_type_id' => $type->id]],
        ]);

        $this->assertCount(2, $delivery->babies);
        $this->assertSame(1, $delivery->babies[0]->birth_order);
        $this->assertSame(2, $delivery->babies[1]->birth_order);
        $this->assertTrue($mother->fresh()->obstetricHistory->had_heavy_bleeding_after_birth);
        $this->assertSame(1, $mother->fresh()->obstetricHistory->stillbirths_count);
        Event::assertDispatched(BabyRegistered::class, 1);
    }

    public function test_changing_preterm_and_low_birth_weight_settings_changes_new_flags(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        Settings::forget();
        SystemSetting::query()->where('key', 'clinical.preterm_weeks')->update(['value' => '41']);
        SystemSetting::query()->where('key', 'clinical.low_birth_weight_g')->update(['value' => '3500']);
        Settings::forget();

        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $delivery = $this->recordDelivery($midwife, $mother, [
            'babies' => [[
                'birth_outcome' => 'live_birth',
                'sex' => 'female',
                'birth_weight_g' => 3200,
                'current_feeding_type' => 'unknown',
            ]],
        ]);

        $baby = $delivery->babies->first();
        $this->assertTrue($baby->is_preterm);
        $this->assertTrue($baby->is_low_birth_weight);
    }
}
