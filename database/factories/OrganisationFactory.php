<?php

namespace Database\Factories;

use App\Enums\BillingPlan;
use App\Enums\OrganisationStatus;
use App\Enums\OrganisationType;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organisation>
 */
class OrganisationFactory extends Factory
{
    protected $model = Organisation::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'type' => OrganisationType::Ngo,
            'contact_person' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+2119'.fake()->numerify('#######'),
            'status' => OrganisationStatus::Prospect,
            'billing_plan' => BillingPlan::PerClinic,
            'contract_start' => null,
            'contract_end' => null,
            'notes' => null,
        ];
    }
}
