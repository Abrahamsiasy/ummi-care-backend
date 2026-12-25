<?php

namespace Tests\Feature\Api;

use App\Enums\DangerSignAppliesTo;
use App\Models\Mother;
use App\Models\SyncConflict;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Str;

class SyncPushTest extends ApiTestCase
{
    public function test_pushing_a_visit_for_an_unassigned_mother_is_rejected_and_detail_is_404(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $other = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $other->id, 'phone' => '0912400001']);
        $payload = $this->ancPayload($mother, $other);
        $payload['mother_uuid'] = $mother->uuid;
        unset($payload['mother_id']);

        $login = $this->loginStaff($midwife);
        $device = $login['device_uuid'];
        $token = $login['token'];

        $response = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->postJson('/api/v1/sync/push', [
                'device_uuid' => $device,
                'mutations' => [[
                    'mutation_uuid' => (string) Str::uuid(),
                    'entity' => 'visit_bundle',
                    'op' => 'create',
                    'record_uuid' => (string) Str::uuid(),
                    'base_version' => null,
                    'data' => $payload,
                ]],
            ])
            ->assertOk();

        $this->assertSame('rejected', $response->json('data.0.status'));

        $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/mothers/'.$mother->uuid)
            ->assertNotFound();
    }

    public function test_same_mutation_twice_applies_once(): void
    {
        [$midwife, $mother, $token, $device] = $this->readyVisitMother();
        $visitUuid = (string) Str::uuid();
        $mutationUuid = (string) Str::uuid();
        $payload = $this->visitPushPayload($mother, $midwife, $visitUuid);

        $body = [
            'device_uuid' => $device,
            'mutations' => [[
                'mutation_uuid' => $mutationUuid,
                'entity' => 'visit_bundle',
                'op' => 'create',
                'record_uuid' => $visitUuid,
                'data' => $payload,
            ]],
        ];

        $first = $this->withHeaders($this->apiHeaders('1.0.0', $token))->postJson('/api/v1/sync/push', $body)->assertOk();
        $second = $this->withHeaders($this->apiHeaders('1.0.0', $token))->postJson('/api/v1/sync/push', $body)->assertOk();

        $this->assertSame('applied', $first->json('data.0.status'));
        $this->assertSame($first->json('data.0'), $second->json('data.0'));
        $this->assertSame(1, Visit::query()->where('uuid', $visitUuid)->count());
    }

    public function test_visit_without_mother_returns_missing_parent_then_applies_after_registration(): void
    {
        $clinic = $this->clinic();
        $midwife = $this->midwifeAt($clinic);
        $login = $this->loginStaff($midwife);
        $token = $login['token'];
        $device = $login['device_uuid'];
        $motherUuid = (string) Str::uuid();
        $visitUuid = (string) Str::uuid();

        $visit = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->postJson('/api/v1/sync/push', [
                'device_uuid' => $device,
                'mutations' => [[
                    'mutation_uuid' => (string) Str::uuid(),
                    'entity' => 'visit_bundle',
                    'op' => 'create',
                    'record_uuid' => $visitUuid,
                    'data' => [
                        'uuid' => $visitUuid,
                        'visit_type' => 'anc',
                        'mother_uuid' => $motherUuid,
                        'visit_date' => now()->toDateString(),
                        'location_type' => 'facility',
                        'facility_id' => $clinic->id,
                        'performed_by_user_id' => $midwife->id,
                        'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::Pregnancy),
                        'anc' => ['bp_systolic' => 120, 'bp_diastolic' => 80],
                    ],
                ]],
            ])
            ->assertOk();
        $this->assertSame('missing_parent', $visit->json('data.0.status'));

        $registration = $this->registrationPush($clinic, $midwife, $motherUuid);
        $created = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->postJson('/api/v1/sync/push', [
                'device_uuid' => $device,
                'mutations' => [$registration],
            ])
            ->assertOk();
        $this->assertSame('applied', $created->json('data.0.status'));
        $this->assertNotEmpty($created->json('data.0.mother_number'));

        $again = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->postJson('/api/v1/sync/push', [
                'device_uuid' => $device,
                'mutations' => [[
                    'mutation_uuid' => (string) Str::uuid(),
                    'entity' => 'visit_bundle',
                    'op' => 'create',
                    'record_uuid' => $visitUuid,
                    'data' => [
                        'uuid' => $visitUuid,
                        'visit_type' => 'anc',
                        'mother_uuid' => $motherUuid,
                        'visit_date' => now()->toDateString(),
                        'location_type' => 'facility',
                        'facility_id' => $clinic->id,
                        'performed_by_user_id' => $midwife->id,
                        'danger_signs' => $this->answeredSigns(DangerSignAppliesTo::Pregnancy),
                        'anc' => ['bp_systolic' => 120, 'bp_diastolic' => 80],
                    ],
                ]],
            ])
            ->assertOk();
        $this->assertSame('applied', $again->json('data.0.status'));
    }

    public function test_registration_without_consent_is_rejected_and_duplicate_can_be_confirmed(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $existing = $this->registerMother($admin, $clinic, [
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912400099',
            'first_name' => 'Asha',
            'last_name' => 'Lado',
        ]);
        $login = $this->loginStaff($midwife);
        $token = $login['token'];
        $device = $login['device_uuid'];

        $noConsent = $this->registrationPush($clinic, $midwife, (string) Str::uuid(), ['consents' => []]);
        $rejected = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->postJson('/api/v1/sync/push', ['device_uuid' => $device, 'mutations' => [$noConsent]])
            ->assertOk();
        $this->assertSame('rejected', $rejected->json('data.0.status'));

        $dupUuid = (string) Str::uuid();
        $dup = $this->registrationPush($clinic, $midwife, $dupUuid, [
            'phone' => '0912400099',
            'first_name' => 'Asha',
            'last_name' => 'Lado',
        ]);
        $suspected = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->postJson('/api/v1/sync/push', ['device_uuid' => $device, 'mutations' => [$dup]])
            ->assertOk();
        $this->assertSame('duplicate_suspected', $suspected->json('data.0.status'));

        $dup['mutation_uuid'] = (string) Str::uuid();
        $dup['data']['confirm_not_duplicate'] = true;
        $applied = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->postJson('/api/v1/sync/push', ['device_uuid' => $device, 'mutations' => [$dup]])
            ->assertOk();
        $this->assertSame('applied', $applied->json('data.0.status'));
        $this->assertNotNull(Mother::query()->where('uuid', $dupUuid)->value('mother_number'));
        $this->assertNotNull($existing->mother_number);
    }

    public function test_old_base_version_merges_or_conflicts(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912400101']);
        $login = $this->loginStaff($midwife);
        $token = $login['token'];
        $device = $login['device_uuid'];
        $base = $mother->version;

        $mother->update(['notes' => 'server notes']);
        $mother->refresh();

        $merge = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->postJson('/api/v1/sync/push', [
                'device_uuid' => $device,
                'mutations' => [[
                    'mutation_uuid' => (string) Str::uuid(),
                    'entity' => 'mother',
                    'op' => 'update',
                    'record_uuid' => $mother->uuid,
                    'base_version' => $base,
                    'changed_fields' => ['village' => ['base_value' => $mother->village]],
                    'data' => ['village' => 'New village', 'notes' => 'server notes'],
                ]],
            ])
            ->assertOk();
        $this->assertSame('applied', $merge->json('data.0.status'));
        $this->assertSame('New village', $mother->fresh()->village);

        $mother->refresh();
        $old = $mother->version;
        $mother->update(['phone' => '0912400102']);
        $conflict = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->postJson('/api/v1/sync/push', [
                'device_uuid' => $device,
                'mutations' => [[
                    'mutation_uuid' => (string) Str::uuid(),
                    'entity' => 'mother',
                    'op' => 'update',
                    'record_uuid' => $mother->uuid,
                    'base_version' => $old,
                    'changed_fields' => ['phone' => ['base_value' => '0912400101']],
                    'data' => ['phone' => '0912400103'],
                ]],
            ])
            ->assertOk();
        $this->assertSame('conflict', $conflict->json('data.0.status'));
        $this->assertDatabaseHas('sync_conflicts', ['record_uuid' => $mother->uuid, 'status' => 'open']);
    }

    public function test_supervisor_can_resolve_a_conflict(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $supervisor = $this->supervisorAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912400111']);
        $conflict = SyncConflict::factory()->create([
            'entity' => 'mother',
            'record_uuid' => $mother->uuid,
            'user_id' => $midwife->id,
            'fields' => ['village'],
            'client_values' => ['village' => 'Client village'],
            'server_values' => ['village' => $mother->village],
        ]);

        $this->actingAs($supervisor)
            ->post(route('sync-conflicts.keep', $conflict))
            ->assertRedirect();
        $this->assertSame('kept_server', $conflict->fresh()->status->value);

        $other = SyncConflict::factory()->create([
            'entity' => 'mother',
            'record_uuid' => $mother->uuid,
            'user_id' => $midwife->id,
            'fields' => ['village'],
            'client_values' => ['village' => 'Applied village'],
            'server_values' => ['village' => $mother->village],
        ]);
        $this->actingAs($supervisor)
            ->post(route('sync-conflicts.apply', $other))
            ->assertRedirect();
        $this->assertSame('applied_client', $other->fresh()->status->value);
        $this->assertSame('Applied village', $mother->fresh()->village);
    }

    public function test_push_of_201_mutations_is_refused(): void
    {
        $clinic = $this->clinic();
        $midwife = $this->midwifeAt($clinic);
        $login = $this->loginStaff($midwife);
        $mutations = [];
        for ($i = 0; $i < 201; $i++) {
            $mutations[] = [
                'mutation_uuid' => (string) Str::uuid(),
                'entity' => 'mother',
                'op' => 'update',
                'record_uuid' => (string) Str::uuid(),
                'data' => [],
            ];
        }

        $this->withHeaders($this->apiHeaders('1.0.0', $login['token']))
            ->postJson('/api/v1/sync/push', [
                'device_uuid' => $login['device_uuid'],
                'mutations' => $mutations,
            ])
            ->assertStatus(422);
    }

    /**
     * @return array{0: User, 1: Mother, 2: string, 3: string}
     */
    private function readyVisitMother(): array
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912400201']);
        $login = $this->loginStaff($midwife);

        return [$midwife, $mother->fresh(), $login['token'], $login['device_uuid']];
    }

    /**
     * @return array<string, mixed>
     */
    private function visitPushPayload(Mother $mother, $midwife, string $uuid): array
    {
        $payload = $this->ancPayload($mother, $midwife);
        $payload['uuid'] = $uuid;
        $payload['mother_uuid'] = $mother->uuid;
        unset($payload['mother_id'], $payload['pregnancy_id']);

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function registrationPush($clinic, $midwife, string $uuid, array $overrides = []): array
    {
        $data = $this->payload($clinic, $midwife, $overrides);
        $data['uuid'] = $uuid;
        $data['primary_midwife_id'] = $midwife->id;

        return [
            'mutation_uuid' => (string) Str::uuid(),
            'entity' => 'mother_registration',
            'op' => 'create',
            'record_uuid' => $uuid,
            'data' => $data,
        ];
    }
}
