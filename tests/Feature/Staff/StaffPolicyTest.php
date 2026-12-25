<?php

namespace Tests\Feature\Staff;

use App\Enums\RoleName;
use App\Models\StaffDocument;
use App\Models\User;

class StaffPolicyTest extends StaffTestCase
{
    public function test_each_role_has_one_allowed_and_one_denied_staff_action(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $lead = User::factory()->role(RoleName::ClinicalLead)->create();
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $clerk = $this->makeStaff(RoleName::DataClerk, [], $clinic);
        $partner = User::factory()->role(RoleName::PartnerViewer)->create();
        $document = StaffDocument::factory()->create([
            'staff_profile_id' => $midwife->staffProfile->id,
        ]);

        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertFalse($admin->can('deactivate', $admin));

        $this->assertFalse($lead->can('viewAny', User::class));
        $this->assertTrue($lead->can('view', $lead));

        $this->assertTrue($supervisor->can('viewAny', User::class));
        $this->assertFalse($supervisor->can('create', User::class));
        $this->assertTrue($supervisor->can('verify', $document));
        $this->assertFalse($supervisor->can('create', [StaffDocument::class, $midwife]));

        $this->assertFalse($midwife->can('viewAny', User::class));
        $this->assertTrue($midwife->can('create', [StaffDocument::class, $midwife]));

        $this->assertFalse($clerk->can('viewAny', User::class));
        $this->assertTrue($clerk->can('view', $clerk));

        $this->assertFalse($partner->can('viewAny', User::class));
        $this->assertTrue($partner->can('viewPhoto', $partner));
    }
}
