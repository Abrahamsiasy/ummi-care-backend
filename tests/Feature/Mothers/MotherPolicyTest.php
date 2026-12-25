<?php

namespace Tests\Feature\Mothers;

use App\Enums\RoleName;
use App\Models\Mother;
use App\Models\User;

class MotherPolicyTest extends MotherTestCase
{
    public function test_each_role_has_one_allowed_and_one_denied_mother_action(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $lead = User::factory()->role(RoleName::ClinicalLead)->create();
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $clerk = $this->makeStaff(RoleName::DataClerk, [], $clinic);
        $partner = User::factory()->role(RoleName::PartnerViewer)->create();
        $mother = $this->registerMother($admin, $clinic, ['primary_midwife_id' => $midwife->id, 'phone' => '0912 100 015']);

        $this->assertTrue($admin->can('view', $mother));
        $this->assertFalse($admin->can('viewSensitive', $mother));

        $this->assertTrue($lead->can('view', $mother));
        $this->assertFalse($lead->can('create', Mother::class));

        $this->assertTrue($supervisor->can('assign', $mother));
        $this->assertTrue($supervisor->can('create', Mother::class));

        $this->assertTrue($midwife->can('view', $mother));
        $this->assertFalse($midwife->can('assign', $mother));

        $this->assertTrue($clerk->can('create', Mother::class));
        $this->assertFalse($clerk->can('viewSensitive', $mother));

        $this->assertFalse($partner->can('viewAny', Mother::class));
        $this->assertFalse($partner->can('view', $mother));
    }
}
