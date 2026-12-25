<?php

namespace Tests\Feature\Api;

use App\Enums\RoleName;
use App\Enums\UnassignReason;
use App\Models\ConditionType;
use App\Services\Mothers\HealthRecordService;
use App\Services\Mothers\MotherAssignmentService;
use App\Services\StaffAssignmentService;
use App\Services\VisitService;

class SyncPullTest extends ApiTestCase
{
    public function test_pull_for_midwife_returns_only_assigned_mothers_and_pages_with_a_stable_cursor(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $other = $this->midwifeAt($clinic);
        $mine = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912300001']);
        $theirs = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $other->id, 'phone' => '0912300002', 'first_name' => 'Other']);
        $this->generatePregnancySchedule($mine);
        app(VisitService::class)->record($this->ancPayload($mine->fresh(), $midwife), $midwife);

        $token = $this->actingAsStaff($midwife);
        $first = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/sync/pull?limit=2')
            ->assertOk();

        $uuids = collect($first->json('data.records.mothers'))->pluck('uuid');
        $this->assertTrue($uuids->contains($mine->uuid) || $first->json('meta.has_more'));

        $cursor = $first->json('meta.next_cursor');
        $second = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/sync/pull?limit=2&cursor='.urlencode($cursor))
            ->assertOk();
        $this->assertSame($cursor, $first->json('meta.next_cursor'));

        $allMothers = [];
        $cursor = null;
        do {
            $url = '/api/v1/sync/pull?limit=50'.($cursor ? '&cursor='.urlencode($cursor) : '');
            $page = $this->withHeaders($this->apiHeaders('1.0.0', $token))->getJson($url)->assertOk();
            $allMothers = array_merge($allMothers, collect($page->json('data.records.mothers'))->pluck('uuid')->all());
            $cursor = $page->json('meta.has_more') ? $page->json('meta.next_cursor') : null;
        } while ($cursor);

        $this->assertContains($mine->uuid, $allMothers);
        $this->assertNotContains($theirs->uuid, $allMothers);

        $full = $this->withHeaders($this->apiHeaders('1.0.0', $token))->getJson('/api/v1/sync/pull?limit=500')->assertOk();
        $this->assertNotEmpty($full->json('data.records.schedule_items'));
        $this->assertNotEmpty($full->json('data.records.visits'));
        $this->assertArrayHasKey('reference', $full->json('data'));
        $this->assertNotNull($second->json('meta.next_cursor'));
    }

    public function test_supervisor_pull_returns_every_mother_at_the_clinic(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $supervisor = $this->supervisorAt($clinic);
        $one = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912300011']);
        $two = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912300012', 'first_name' => 'B']);

        $token = $this->actingAsStaff($supervisor);
        $page = $this->withHeaders($this->apiHeaders('1.0.0', $token))->getJson('/api/v1/sync/pull?limit=500')->assertOk();
        $uuids = collect($page->json('data.records.mothers'))->pluck('uuid');
        $this->assertTrue($uuids->contains($one->uuid));
        $this->assertTrue($uuids->contains($two->uuid));
    }

    public function test_soft_deleted_rows_are_sent_as_tombstones(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912300021']);
        $mother->delete();

        $token = $this->actingAsStaff($midwife);
        $page = $this->withHeaders($this->apiHeaders('1.0.0', $token))->getJson('/api/v1/sync/pull?limit=500')->assertOk();
        $row = collect($page->json('data.records.mothers'))->firstWhere('uuid', $mother->uuid);
        $this->assertNotNull($row);
        $this->assertNotNull($row['deleted_at']);
    }

    public function test_assigning_and_ending_a_mother_updates_the_next_pull(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $cover = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $cover->id, 'phone' => '0912300031']);

        $token = $this->actingAsStaff($midwife);
        $first = $this->withHeaders($this->apiHeaders('1.0.0', $token))->getJson('/api/v1/sync/pull?limit=500')->assertOk();
        $this->assertNotContains($mother->uuid, collect($first->json('data.records.mothers'))->pluck('uuid'));

        app(MotherAssignmentService::class)->assign($mother, $midwife, $admin, false);
        $second = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/sync/pull?limit=500&cursor='.urlencode($first->json('meta.next_cursor')))
            ->assertOk();
        $this->assertContains($mother->uuid, collect($second->json('data.records.mothers'))->pluck('uuid'));

        $assignment = $mother->fresh()->activeMidwifeAssignments()->where('midwife_id', $midwife->id)->first();
        app(MotherAssignmentService::class)->end($assignment, $admin, UnassignReason::CoverEnded, false);
        $third = $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/sync/pull?limit=500&cursor='.urlencode($second->json('meta.next_cursor')))
            ->assertOk();
        $this->assertContains($mother->uuid, $third->json('meta.removed_mothers'));
    }

    public function test_changing_clinic_assignment_returns_reset_required(): void
    {
        $clinic = $this->clinic();
        $otherClinic = $this->clinic();
        $midwife = $this->midwifeAt($clinic);
        $token = $this->actingAsStaff($midwife);
        $first = $this->withHeaders($this->apiHeaders('1.0.0', $token))->getJson('/api/v1/sync/pull?limit=500')->assertOk();

        $assignment = $midwife->activeAssignments()->first();
        app(StaffAssignmentService::class)->end($assignment);
        app(StaffAssignmentService::class)->assign($midwife->fresh(), ['facility_id' => $otherClinic->id, 'is_primary' => true]);

        $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/sync/pull?limit=500&cursor='.urlencode($first->json('meta.next_cursor')))
            ->assertOk()
            ->assertJsonPath('meta.reset_required', true);
    }

    public function test_restricted_rows_are_absent_from_pull_without_sensitive_permission(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $clerk = $this->makeStaff(RoleName::DataClerk, [], $clinic);
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912300041']);
        $hiv = ConditionType::query()->where('code', 'hiv')->firstOrFail();
        app(HealthRecordService::class)->addCondition($mother, [
            'condition_type_id' => $hiv->id,
            'details' => 'private',
        ]);

        $token = $this->actingAsStaff($clerk);
        $page = $this->withHeaders($this->apiHeaders('1.0.0', $token))->getJson('/api/v1/sync/pull?limit=500')->assertOk();
        $this->assertSame([], $page->json('data.records.health_conditions'));
        $this->assertGreaterThan(0, $page->json('meta.restricted_count'));

        $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/mothers/'.$mother->uuid)
            ->assertOk()
            ->assertJsonPath('data.restricted_count', 1);
    }
}
