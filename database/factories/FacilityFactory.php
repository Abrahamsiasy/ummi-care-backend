<?php

namespace Database\Factories;

use App\Enums\FacilityOwnership;
use App\Enums\FacilityStatus;
use App\Models\Area;
use App\Models\Facility;
use App\Models\FacilityType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    protected $model = Facility::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company().' Clinic',
            'code' => strtoupper(fake()->unique()->bothify('CLN###')),
            'facility_type_id' => FacilityType::factory(),
            'area_id' => Area::factory(),
            'ownership' => FacilityOwnership::Government,
            'is_referral_facility' => false,
            'status' => FacilityStatus::Active,
        ];
    }
}
