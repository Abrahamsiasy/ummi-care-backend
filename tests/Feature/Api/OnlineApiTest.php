<?php

namespace Tests\Feature\Api;

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\SyncConflict;

class OnlineApiTest extends ApiTestCase
{
    public function test_online_lists_and_detail_follow_scope_and_write_viewed_audit(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $other = $this->midwifeAt($clinic);
        $mine = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912600001']);
        $theirs = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $other->id, 'phone' => '0912600002', 'first_name' => 'Zed']);
        $this->generatePregnancySchedule($mine);
        $token = $this->actingAsStaff($midwife);

        $list = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/mothers?search=Asha')
            ->assertOk();
        $uuids = collect($list->json('data'))->pluck('uuid');
        $this->assertTrue($uuids->contains($mine->uuid));
        $this->assertFalse($uuids->contains($theirs->uuid));

        $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/mothers/'.$mine->uuid)
            ->assertOk()
            ->assertJsonPath('data.uuid', $mine->uuid);

        $this->assertTrue(AuditLog::query()->where('action', 'viewed')->where('auditable_id', $mine->id)->exists());

        $this->withHeaders($this->apiHeaders('1.0.0', $token))->getJson('/api/v1/worklist/due')->assertOk();
        $this->withHeaders($this->apiHeaders('1.0.0', $token))->getJson('/api/v1/worklist/missed')->assertOk();
        $this->withHeaders($this->apiHeaders('1.0.0', $token))->getJson('/api/v1/followups')->assertOk();
        $this->withHeaders($this->apiHeaders('1.0.0', $token))->getJson('/api/v1/referrals')->assertOk();

        $delivered = $this->registerTermMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912600003',
            'first_name' => 'BabyMine',
            'last_name' => 'One',
        ]);
        $baby = $this->recordDelivery($midwife, $delivered)->babies->first();
        $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/babies/'.$baby->uuid)
            ->assertOk()
            ->assertJsonPath('data.uuid', $baby->uuid);

        $otherDelivered = $this->registerTermMother($admin, $clinic, [
            'primary_midwife_id' => $other->id,
            'phone' => '0912600004',
            'first_name' => 'BabyTheirs',
            'last_name' => 'Two',
        ]);
        $otherBaby = $this->recordDelivery($other, $otherDelivered)->babies->first();
        $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/babies/'.$otherBaby->uuid)
            ->assertNotFound();
    }

    public function test_supervisor_and_clerk_can_open_online_lists_and_admin_cannot_use_the_api(): void
    {
        $clinic = $this->clinic();
        $supervisor = $this->supervisorAt($clinic);
        $clerk = $this->makeStaff(RoleName::DataClerk, [], $clinic);
        $admin = $this->admin();

        $this->withHeaders($this->apiHeaders('1.0.0', $this->actingAsStaff($supervisor)))
            ->getJson('/api/v1/mothers')
            ->assertOk();
        $this->withHeaders($this->apiHeaders('1.0.0', $this->actingAsStaff($clerk)))
            ->getJson('/api/v1/mothers')
            ->assertOk();
        $this->loginStaff($admin)['response']->assertForbidden();
    }

    public function test_dashboard_devices_pin_and_conflict_screens(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912600011']);
        $login = $this->loginStaff($midwife);
        $device = $this->deviceFor($midwife, $login['device_uuid']);

        $this->actingAs($admin)
            ->get(route('staff.show', [$midwife, 'tab' => 'devices']))
            ->assertOk()
            ->assertSee('Test phone');

        $this->actingAs($admin)
            ->post(route('staff.devices.revoke', $device))
            ->assertRedirect();
        $this->assertNotNull($device->fresh()->revoked_at);

        $this->actingAs($midwife)
            ->post(route('mothers.pin', $mother), [
                'pin' => '654321',
                'pin_confirmation' => '654321',
            ])
            ->assertRedirect();
        $this->assertNotNull($mother->fresh()->account);

        $supervisor = $this->supervisorAt($clinic);
        $this->actingAs($supervisor)
            ->get(route('sync-conflicts.index'))
            ->assertOk();
        $this->actingAs($midwife)
            ->get(route('sync-conflicts.index'))
            ->assertForbidden();
    }

    public function test_device_and_conflict_policies_allow_one_role_and_deny_another(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $supervisor = $this->supervisorAt($clinic);
        $login = $this->loginStaff($midwife);
        $device = $this->deviceFor($midwife, $login['device_uuid']);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912600021']);
        $conflict = SyncConflict::factory()->create([
            'entity' => 'mother',
            'record_uuid' => $mother->uuid,
            'user_id' => $midwife->id,
        ]);

        $this->assertTrue($admin->can('revoke', $device));
        $this->assertFalse($midwife->can('revoke', $device));
        $this->assertTrue($supervisor->can('resolve', $conflict));
        $this->assertFalse($midwife->can('resolve', $conflict));
    }
}
