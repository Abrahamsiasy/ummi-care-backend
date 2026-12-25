<?php

namespace Database\Factories;

use App\Enums\PartnerStatus;
use App\Enums\PartnerType;
use App\Models\PartnerOrganization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PartnerOrganization>
 */
class PartnerOrganizationFactory extends Factory
{
    protected $model = PartnerOrganization::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'type' => PartnerType::Ngo,
            'status' => PartnerStatus::Active,
            'country' => 'SS',
        ];
    }
}
