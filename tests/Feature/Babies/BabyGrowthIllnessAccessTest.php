<?php

namespace Tests\Feature\Babies;

use App\Enums\AuditAction;
use App\Enums\RoleName;
use App\Events\BabyWeightDropped;
use App\Exceptions\DomainException;
use App\Models\AuditLog;
use App\Models\IllnessType;
use App\Notifications\BabyWeightDroppedNotification;
use App\Services\Babies\GrowthService;
use App\Services\Babies\GrowthStandardService;
use App\Services\Babies\IllnessService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

class BabyGrowthIllnessAccessTest extends BabyTestCase
{
    public function test_growth_row_with_no_measurements_fails_and_weight_of_45kg_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $baby = $this->recordDelivery($midwife, $mother)->babies->first();

        try {
            app(GrowthService::class)->record($baby, [
                'measured_on' => now()->toDateString(),
                'source' => 'card',
            ]);
            $this->fail('Expected measurement required');
        } catch (DomainException) {
        }

        $this->expectException(DomainException::class);
        app(GrowthService::class)->record($baby, [
            'measured_on' => now()->toDateString(),
            'weight_kg' => 45,
            'source' => 'card',
        ]);
    }

    public function test_lower_weight_after_day_14_warns_and_notifies_midwives_and_supervisor(): void
    {
        Event::fake([BabyWeightDropped::class]);
        Notification::fake();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'pregnancy' => ['lmp_date' => now()->subWeeks(40)->subDays(20)->toDateString()],
        ]);
        $baby = $this->recordDelivery($midwife, $mother, [
            'delivery_date' => now()->subDays(20)->toDateString(),
        ])->babies->first();

        app(GrowthService::class)->record($baby, [
            'measured_on' => now()->subDays(5)->toDateString(),
            'weight_kg' => 3.4,
            'source' => 'card',
        ]);
        $second = app(GrowthService::class)->record($baby->fresh(), [
            'measured_on' => now()->toDateString(),
            'weight_kg' => 3.1,
            'source' => 'card',
        ]);

        $this->assertNotEmpty($second->warnings);
        Event::assertDispatched(BabyWeightDropped::class);
        Notification::assertSentTo($midwife, BabyWeightDroppedNotification::class);
        Notification::assertSentTo($supervisor, BabyWeightDroppedNotification::class);
    }

    public function test_boy_weighing_2_5kg_at_birth_gets_z_about_minus_two_and_low_flag_below_minus_two(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $baby = $this->recordDelivery($midwife, $mother)->babies->first();

        $measurement = app(GrowthService::class)->record($baby, [
            'measured_on' => $baby->birth_date->toDateString(),
            'weight_kg' => 2.5,
            'source' => 'card',
        ]);

        $this->assertEqualsWithDelta(-2.0, (float) $measurement->weight_for_age_z, 0.15);
        $this->assertSame(0, $measurement->age_days);
        $this->travel(1)->days();
        $low = app(GrowthService::class)->record($baby->fresh(), [
            'measured_on' => now()->toDateString(),
            'weight_kg' => 2.3,
            'source' => 'card',
        ]);
        $this->assertSame('low', app(GrowthStandardService::class)->flag((float) $low->weight_for_age_z));
        $this->assertSame(1, $low->age_days);
    }

    public function test_illness_outcome_died_without_updating_baby_status_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $baby = $this->recordDelivery($midwife, $mother)->babies->first();
        $type = IllnessType::query()->where('code', 'fever')->firstOrFail();

        $this->expectException(DomainException::class);
        app(IllnessService::class)->record($baby, [
            'illness_type_id' => $type->id,
            'onset_date' => now()->toDateString(),
            'severity' => 'severe',
            'treated_at' => 'facility',
            'outcome' => 'died',
        ], $midwife);
    }

    public function test_midwife_sees_only_assigned_babies_and_opening_writes_viewed_audit(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mine = $this->midwifeAt($clinic);
        $other = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $mine->id, 'phone' => '0912 200 001']);
        $otherMother = $this->registerTermMother($admin, $clinic, [
            'primary_midwife_id' => $other->id,
            'first_name' => 'Nyabol',
            'last_name' => 'Deng',
            'phone' => '0912 200 002',
        ]);
        $baby = $this->recordDelivery($mine, $mother)->babies->first();
        $hidden = $this->recordDelivery($other, $otherMother)->babies->first();

        $this->actingAs($mine)->get(route('babies.index'))->assertOk()->assertSee($baby->baby_number)->assertDontSee($hidden->baby_number);
        $this->actingAs($mine)->get(route('babies.show', $baby))->assertOk();
        $this->actingAs($mine)->get(route('babies.show', $hidden))->assertForbidden();

        $this->assertTrue(AuditLog::query()->where('auditable_type', 'baby')->where('auditable_id', $baby->id)->where('action', AuditAction::Viewed)->exists());
    }

    public function test_editing_birth_details_after_the_edit_lock_needs_amend_locked(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $baby = $this->recordDelivery($midwife, $mother)->babies->first();

        $this->travel(49)->hours();

        $this->actingAs($midwife)->put(route('babies.birth', $baby), [
            'birth_weight_g' => 3100,
            'gestation_weeks_at_birth' => 40,
        ])->assertForbidden();

        $this->actingAs($supervisor)->put(route('babies.birth', $baby), [
            'birth_weight_g' => 3100,
            'gestation_weeks_at_birth' => 40,
        ])->assertRedirect();

        $this->assertSame(3100, $baby->fresh()->birth_weight_g);
    }
}
