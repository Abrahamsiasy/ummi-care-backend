<?php

namespace Tests\Feature\Api;

use App\Enums\ContentStatus;
use App\Enums\TipAudience;
use App\Models\WeeklyTip;
use App\Services\Api\MotherAccountService;
use App\Services\Settings;

class MotherAppApiTest extends ApiTestCase
{
    public function test_mother_login_is_forbidden_when_the_mother_app_is_off(): void
    {
        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/mother/auth/login', [
                'phone' => '0912500001',
                'pin' => '654321',
            ])
            ->assertForbidden();
    }

    public function test_mother_logs_in_with_pin_and_sees_only_her_summary_schedule_and_tips(): void
    {
        Settings::set('mother_app.enabled', true);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912500002',
        ]);
        $other = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912500003',
            'first_name' => 'Other',
        ]);
        $this->generatePregnancySchedule($mother);
        app(MotherAccountService::class)->setPin($mother, '654321', $midwife);
        WeeklyTip::query()->updateOrCreate(
            ['audience' => TipAudience::Pregnancy, 'week_number' => 12, 'language_code' => 'en'],
            ['status' => ContentStatus::Approved, 'body' => 'Keep your ANC visits.', 'source' => 'WHO ANC 2016'],
        );

        $login = $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/mother/auth/login', [
                'phone' => '0912500002',
                'pin' => '654321',
            ])
            ->assertOk();
        $token = $login->json('data.token');

        $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/mother/summary')
            ->assertOk()
            ->assertJsonPath('data.name', $mother->displayName());

        $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/mother/schedule')
            ->assertOk();

        $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/mother/visits')
            ->assertOk();

        $tips = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/mother/tips')
            ->assertOk();
        $this->assertNotEmpty($tips->json('data'));

        $this->assertNotSame($other->uuid, $login->json('data.mother_uuid'));
    }

    public function test_five_wrong_pins_lock_the_mother_account(): void
    {
        Settings::set('mother_app.enabled', true);
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912500004',
        ]);
        app(MotherAccountService::class)->setPin($mother, '654321', $midwife);

        for ($i = 0; $i < 5; $i++) {
            $this->withHeaders($this->apiHeaders())
                ->postJson('/api/v1/mother/auth/login', [
                    'phone' => '0912500004',
                    'pin' => '000000',
                ])
                ->assertUnauthorized();
        }

        $this->assertSame('locked', $mother->fresh()->account->status->value);

        $this->travel(2)->minutes();
        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/mother/auth/login', [
                'phone' => '0912500004',
                'pin' => '654321',
            ])
            ->assertForbidden();
    }
}
