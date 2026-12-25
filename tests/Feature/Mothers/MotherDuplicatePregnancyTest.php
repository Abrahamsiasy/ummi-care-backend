<?php

namespace Tests\Feature\Mothers;

use App\Enums\EddMethod;
use App\Enums\PregnancyStatus;
use App\Enums\RoleName;
use App\Events\PregnancyCreated;
use App\Events\PregnancyDatesChanged;
use App\Events\PregnancyStatusChanged;
use App\Exceptions\ActivePregnancyExists;
use App\Exceptions\DomainException;
use App\Exceptions\DuplicateMotherFound;
use App\Services\Mothers\DuplicateMotherFinder;
use App\Services\Mothers\MotherRegistrationService;
use App\Services\Mothers\PregnancyService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;

class MotherDuplicatePregnancyTest extends MotherTestCase
{
    public function test_same_phone_triggers_duplicate_warning_api_409_and_confirm_stores_user(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $first = $this->registerMother($admin, $clinic, ['phone' => '0912 345 678']);

        try {
            $this->registerMother($admin, $clinic, [
                'first_name' => 'Other',
                'last_name' => 'Person',
                'phone' => '0912 345 678',
            ]);
            $this->fail('Expected duplicate');
        } catch (DuplicateMotherFound $e) {
            $this->assertSame(409, $e->status);
            $this->assertTrue($e->candidates->isNotEmpty());
        }

        $second = $this->registerMother($admin, $clinic, [
            'first_name' => 'Other',
            'last_name' => 'Person',
            'phone' => '0912 345 678',
            'confirm_not_duplicate' => true,
        ]);
        $this->assertSame($admin->id, $second->not_duplicate_confirmed_by);
        $this->assertNotSame($first->id, $second->id);

        $payload = $this->payload($clinic, $admin, [
            'first_name' => 'Api',
            'phone' => '0912 345 678',
            'primary_midwife_id' => $first->primary_midwife_id,
        ]);
        $this->actingAs($admin)->postJson(route('mothers.store'), $payload)->assertStatus(409)->assertJsonStructure(['candidates']);
    }

    public function test_duplicate_from_another_midwife_is_found_and_hidden_match_shows_only_limited_fields(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $owner = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $other = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $owner->id,
            'first_name' => 'Asha',
            'last_name' => 'Lado',
            'phone' => '0912 222 333',
        ]);

        $found = app(DuplicateMotherFinder::class)->find([
            'phone' => '0912 222 333',
            'first_name' => 'Asha',
            'last_name' => 'Lado',
            'date_of_birth' => $mother->date_of_birth->toDateString(),
            'area_id' => $clinic->area_id,
            'facility_id' => $clinic->id,
        ], $other);

        $this->assertTrue($found->isNotEmpty());
        $row = $found->first();
        $this->assertFalse($row['visible']);
        $this->assertSame($mother->initials(), $row['initials']);
        $this->assertArrayNotHasKey('name', $row);
        $this->assertArrayHasKey('birth_year', $row);
        $this->assertArrayHasKey('area', $row);
        $this->assertArrayHasKey('clinic', $row);
    }

    public function test_lmp_calculates_edd_and_edd_only_is_accepted(): void
    {
        Carbon::setTestNow('2027-03-01');
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, [
            'pregnancy' => ['lmp_date' => '2027-01-01'],
            'registration_date' => '2027-03-01',
        ]);
        $this->assertSame('2027-10-08', $mother->activePregnancy->edd_date->toDateString());
        $this->assertSame(EddMethod::Lmp, $mother->activePregnancy->edd_method);

        $eddPayload = $this->payload($clinic, $admin, [
            'first_name' => 'Edd',
            'phone' => '0912 000 111',
            'primary_midwife_id' => $mother->primary_midwife_id,
            'registration_date' => '2027-03-01',
        ]);
        $eddPayload['pregnancy'] = ['edd_date' => '2027-08-01', 'edd_method' => 'mother_estimate'];
        $second = app(MotherRegistrationService::class)->register($eddPayload, $admin);
        $this->assertNull($second->activePregnancy->lmp_date);
        $this->assertGreaterThan(0, $second->activePregnancy->gestationalAgeToday()['weeks']);
        Carbon::setTestNow();
    }

    public function test_second_active_pregnancy_fails_with_409(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic);

        try {
            app(PregnancyService::class)->create($mother, ['lmp_date' => now()->subWeeks(10)->toDateString()]);
            $this->fail('Expected 409');
        } catch (ActivePregnancyExists $e) {
            $this->assertSame(409, $e->status);
        }
    }

    public function test_changing_lmp_recalculates_edd_and_fires_event(): void
    {
        Event::fake([PregnancyDatesChanged::class]);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic);
        $pregnancy = $mother->activePregnancy;
        $newLmp = now()->subWeeks(18)->toDateString();

        $updated = app(PregnancyService::class)->update($pregnancy, ['lmp_date' => $newLmp, 'edd_method' => 'lmp']);
        $this->assertSame(Carbon::parse($newLmp)->addDays(280)->toDateString(), $updated->edd_date->toDateString());
        Event::assertDispatched(PregnancyDatesChanged::class);
    }

    public function test_ended_early_without_reason_fails_and_with_reason_succeeds(): void
    {
        Event::fake([PregnancyStatusChanged::class]);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic);

        try {
            app(PregnancyService::class)->changeStatus($mother->activePregnancy, PregnancyStatus::EndedEarly, null, now()->toDateString());
            $this->fail('Expected reason required');
        } catch (DomainException $e) {
            $this->assertSame(__('mothers.ended_reason_required'), $e->getMessage());
        }

        $updated = app(PregnancyService::class)->changeStatus($mother->activePregnancy, PregnancyStatus::EndedEarly, 'miscarriage', now()->toDateString());
        $this->assertSame(PregnancyStatus::EndedEarly, $updated->status);
        Event::assertDispatched(PregnancyStatusChanged::class);
    }

    public function test_already_delivered_registration_creates_delivered_pregnancy_and_no_pregnancy_schedule(): void
    {
        Event::fake([PregnancyCreated::class]);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, [
            'pregnancy' => [
                'lmp_date' => now()->subWeeks(40)->toDateString(),
                'already_delivered' => true,
                'delivery_date' => now()->toDateString(),
            ],
        ]);

        $pregnancy = $mother->pregnancies()->first();
        $this->assertSame(PregnancyStatus::Delivered, $pregnancy->status);
        Event::assertNotDispatched(PregnancyCreated::class);
    }
}
