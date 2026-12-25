<?php

namespace Tests\Feature\Mothers;

use App\Enums\AreaLevel;
use App\Enums\ConsentMethod;
use App\Enums\ConsentType;
use App\Enums\ContentStatus;
use App\Enums\FacilityOwnership;
use App\Enums\FacilityStatus;
use App\Enums\RoleName;
use App\Models\Area;
use App\Models\ConsentText;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\Mother;
use App\Models\StaffCadre;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\Mothers\MotherRegistrationService;
use App\Services\StaffAssignmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class MotherTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        ConsentText::query()->update(['status' => ContentStatus::Approved]);
    }

    protected function admin(): User
    {
        return User::factory()->role(RoleName::Admin)->create();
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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function payload(Facility $clinic, User $by, array $overrides = []): array
    {
        $base = [
            'first_name' => 'Asha',
            'last_name' => 'Lado',
            'date_of_birth' => now()->subYears(25)->toDateString(),
            'phone' => '0912 345 678',
            'phone_type' => 'basic',
            'phone_owner' => 'own',
            'preferred_language_code' => 'en',
            'area_id' => $clinic->area_id,
            'facility_id' => $clinic->id,
            'primary_midwife_id' => $overrides['primary_midwife_id'] ?? null,
            'consents' => [
                [
                    'consent_type' => ConsentType::DataStorage->value,
                    'granted' => true,
                    'method' => ConsentMethod::VerbalWitnessed->value,
                    'witnessed_by' => $by->id,
                    'language_code' => 'en',
                ],
                [
                    'consent_type' => ConsentType::Sms->value,
                    'granted' => true,
                    'method' => ConsentMethod::VerbalWitnessed->value,
                    'witnessed_by' => $by->id,
                    'language_code' => 'en',
                ],
            ],
            'pregnancy' => [
                'lmp_date' => now()->subWeeks(20)->toDateString(),
            ],
        ];

        foreach (['pregnancy', 'history', 'consents'] as $replace) {
            if (array_key_exists($replace, $overrides)) {
                $base[$replace] = $overrides[$replace];
                unset($overrides[$replace]);
            }
        }

        return array_replace_recursive($base, $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function registerMother(User $by, Facility $clinic, array $overrides = []): Mother
    {
        if (! isset($overrides['primary_midwife_id']) && ! $by->hasRoleName(RoleName::Midwife)) {
            $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
            $overrides['primary_midwife_id'] = $midwife->id;
        }

        return app(MotherRegistrationService::class)->register($this->payload($clinic, $by, $overrides), $by);
    }
}
