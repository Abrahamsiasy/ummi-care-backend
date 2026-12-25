<?php

namespace Tests\Feature\Staff;

use App\Enums\AreaLevel;
use App\Enums\FacilityOwnership;
use App\Enums\FacilityStatus;
use App\Enums\RoleName;
use App\Models\Area;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\StaffCadre;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\StaffAssignmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class StaffTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function admin(): User
    {
        return User::factory()->role(RoleName::Admin)->create();
    }

    protected function superAdmin(): User
    {
        return User::factory()->superAdmin()->create();
    }

    protected function clinic(?Area $area = null): Facility
    {
        $area ??= Area::factory()->create(['level' => AreaLevel::Boma, 'name' => 'Boma '.fake()->unique()->numerify('###')]);

        return Facility::factory()->create([
            'area_id' => $area->id,
            'facility_type_id' => FacilityType::query()->first()->id,
            'ownership' => FacilityOwnership::Government,
            'status' => FacilityStatus::Active,
        ]);
    }

    protected function cadre(string $code = 'midwife'): StaffCadre
    {
        return StaffCadre::query()->where('code', $code)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function makeStaff(RoleName $role, array $overrides = [], ?Facility $clinic = null): User
    {
        $user = User::factory()->role($role)->create($overrides);
        StaffProfile::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Test',
            'last_name' => $role->value,
            'cadre_id' => $this->cadre($role === RoleName::Midwife ? 'midwife' : 'nurse')->id,
        ]);

        if ($clinic && in_array($role, [RoleName::Midwife, RoleName::Supervisor, RoleName::DataClerk], true)) {
            app(StaffAssignmentService::class)->assign($user, [
                'facility_id' => $clinic->id,
                'is_primary' => true,
            ]);
        }

        return $user->fresh(['staffProfile', 'roles']);
    }
}
