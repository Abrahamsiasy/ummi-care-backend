<?php

namespace Tests\Feature\Babies;

use App\Enums\RoleName;
use App\Models\Baby;
use App\Models\Delivery;

class BabyPolicyTest extends BabyTestCase
{
    public function test_each_role_has_one_allowed_and_one_denied_baby_action(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->midwifeAt($clinic);
        $mother = $this->registerTermMother($admin, $clinic, ['primary_midwife_id' => $midwife->id]);
        $baby = $this->recordDelivery($midwife, $mother)->babies->first();

        $this->assertTrue($admin->can('viewAny', Baby::class));
        $this->assertFalse($admin->can('create', [Delivery::class, $mother]));

        $lead = $this->makeStaff(RoleName::ClinicalLead);
        $this->assertTrue($lead->can('view', $baby));
        $this->assertFalse($lead->can('create', [Delivery::class, $mother]));

        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $this->assertTrue($supervisor->can('create', [Delivery::class, $mother]));
        $this->assertFalse($supervisor->can('delete', $mother));

        $this->assertTrue($midwife->can('view', $baby));
        $otherMidwife = $this->midwifeAt($clinic);
        $this->assertFalse($otherMidwife->can('view', $baby));

        $clerk = $this->makeStaff(RoleName::DataClerk, [], $clinic);
        $this->assertTrue($clerk->can('viewAny', Baby::class));
        $this->assertFalse($clerk->can('viewSensitive', $baby));

        $partner = $this->makeStaff(RoleName::PartnerViewer);
        $this->assertFalse($partner->can('viewAny', Baby::class));
        $this->assertFalse($partner->can('view', $baby));
    }
}
