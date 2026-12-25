<?php

namespace Tests\Feature\Reports;

use App\Enums\RoleName;
use App\Models\Facility;
use App\Models\Mother;
use App\Models\PartnerOrganization;
use App\Models\Pregnancy;
use App\Models\User;
use App\Services\Mothers\MotherAssignmentService;
use Tests\Feature\Mothers\MotherTestCase;

abstract class ReportTestCase extends MotherTestCase
{
    /**
     * @param  array<string, mixed>  $motherOverrides
     * @param  array<string, mixed>  $pregnancyOverrides
     */
    protected function motherAt(Facility $clinic, User $by, array $motherOverrides = [], array $pregnancyOverrides = []): Mother
    {
        $mother = Mother::factory()->create(array_merge([
            'facility_id' => $clinic->id,
            'area_id' => $clinic->area_id,
            'registered_by' => $by->id,
            'registration_date' => now()->toDateString(),
        ], $motherOverrides));

        Pregnancy::factory()->create(array_merge([
            'mother_id' => $mother->id,
        ], $pregnancyOverrides));

        return $mother->fresh(['pregnancies']);
    }

    protected function assign(Mother $mother, User $midwife, User $by): void
    {
        app(MotherAssignmentService::class)->assign($mother, $midwife, $by, true);
    }

    protected function partnerViewer(Facility $clinic): User
    {
        $partner = PartnerOrganization::factory()->create();
        $partner->areas()->attach($clinic->area_id);

        $user = $this->makeStaff(RoleName::PartnerViewer);
        $user->staffProfile->update(['partner_organization_id' => $partner->id]);

        return $user->fresh(['staffProfile', 'roles']);
    }
}
