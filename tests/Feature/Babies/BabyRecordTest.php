<?php

namespace Tests\Feature\Babies;

use App\Enums\BabyStatus;
use App\Events\BabyDied;
use App\Events\BabyRegistered;
use App\Exceptions\DomainException;
use App\Models\ConditionType;
use App\Models\Vaccine;
use App\Services\Babies\BabyService;
use App\Services\Babies\DeliveryService;
use App\Services\Mothers\HealthRecordService;
use App\Services\Mothers\MotherRegistrationService;
use Illuminate\Support\Facades\Event;

class BabyRecordTest extends BabyTestCase
{
    public function test_baby_number_is_mother_number_plus_birth_order_and_assigned_at_sync_for_offline(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $delivery = $this->recordDelivery($midwife, $mother);
        $this->assertSame($mother->mother_number.'-1', $delivery->babies->first()->baby_number);

        $offline = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'first_name' => 'Ayen',
            'last_name' => 'Majok',
            'phone' => '0912 345 679',
            'offline' => true,
            'pregnancy' => ['lmp_date' => now()->subWeeks(40)->toDateString()],
        ]);
        $offlineDelivery = $this->recordDelivery($midwife, $offline, ['offline' => true]);
        $baby = $offlineDelivery->babies->first();
        $this->assertNull($baby->baby_number);

        app(MotherRegistrationService::class)->assignNumberOnSync($offline->fresh());
        app(DeliveryService::class)->assignNumbersOnSync($offline->fresh());
        $this->assertSame($offline->fresh()->mother_number.'-1', $baby->fresh()->baby_number);
    }

    public function test_gestation_is_calculated_from_edd_and_thresholds_flag_preterm_and_low_weight(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'pregnancy' => ['lmp_date' => now()->subWeeks(36)->toDateString()],
        ]);
        $delivery = $this->recordDelivery($midwife, $mother, [
            'babies' => [[
                'birth_outcome' => 'live_birth',
                'sex' => 'male',
                'birth_weight_g' => 2400,
                'current_feeding_type' => 'unknown',
            ]],
        ]);
        $baby = $delivery->babies->first();

        $this->assertSame(36, $baby->gestation_weeks_at_birth);
        $this->assertTrue($baby->is_preterm);
        $this->assertTrue($baby->is_low_birth_weight);
    }

    public function test_stillbirth_rejects_apgar_feeding_and_caregiver_and_gets_not_applicable(): void
    {
        Event::fake([BabyRegistered::class]);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);

        try {
            $this->recordDelivery($midwife, $mother, [
                'babies' => [[
                    'birth_outcome' => 'stillbirth',
                    'sex' => 'female',
                    'apgar_1min' => 0,
                    'current_feeding_type' => 'unknown',
                ]],
            ]);
            $this->fail('Expected stillbirth field rejection');
        } catch (DomainException) {
        }

        $delivery = $this->recordDelivery($midwife, $mother->fresh(), [
            'babies' => [[
                'birth_outcome' => 'stillbirth',
                'sex' => 'female',
                'birth_weight_g' => 2800,
            ]],
        ]);
        $baby = $delivery->babies->first();
        $this->assertSame(BabyStatus::NotApplicable, $baby->status);
        Event::assertNotDispatched(BabyRegistered::class);
    }

    public function test_birth_defects_without_congenital_condition_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);

        $this->expectException(DomainException::class);
        $this->recordDelivery($midwife, $mother, [
            'babies' => [[
                'birth_outcome' => 'live_birth',
                'sex' => 'male',
                'current_feeding_type' => 'unknown',
                'birth_defects_present' => true,
            ]],
        ]);
    }

    public function test_mother_only_condition_cannot_be_added_to_a_baby_and_vaccine_before_birth_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $baby = $this->recordDelivery($midwife, $mother)->babies->first();
        $motherOnly = ConditionType::query()->where('code', 'heart_disease')->firstOrFail();
        $bcg = Vaccine::query()->where('code', 'bcg')->firstOrFail();

        try {
            app(HealthRecordService::class)->addCondition($baby, ['condition_type_id' => $motherOnly->id]);
            $this->fail('Expected mother-only condition rejection');
        } catch (DomainException) {
        }

        $this->expectException(DomainException::class);
        app(HealthRecordService::class)->addVaccination($baby, [
            'vaccine_id' => $bcg->id,
            'dose_number' => 1,
            'given_date' => $baby->birth_date->copy()->subDay()->toDateString(),
            'source' => 'card',
        ]);
    }

    public function test_baby_death_within_28_days_adds_neonatal_death_and_fires_event(): void
    {
        Event::fake([BabyDied::class]);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $baby = $this->recordDelivery($midwife, $mother)->babies->first();

        app(BabyService::class)->changeStatus($baby, BabyStatus::Died, [
            'death_date' => now()->toDateString(),
        ], $midwife);

        $this->assertSame(1, $mother->fresh()->obstetricHistory->neonatal_deaths_count);
        Event::assertDispatched(BabyDied::class);
    }

    public function test_editing_name_does_not_change_baby_number(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $baby = $this->recordDelivery($midwife, $mother)->babies->first();
        $number = $baby->baby_number;

        app(BabyService::class)->updateProfile($baby, ['first_name' => 'Nyamal', 'sex' => 'male']);

        $this->assertSame($number, $baby->fresh()->baby_number);
        $this->assertSame('Nyamal', $baby->fresh()->first_name);
    }
}
