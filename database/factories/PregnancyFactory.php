<?php

namespace Database\Factories;

use App\Enums\EddMethod;
use App\Enums\PlannedDeliveryPlace;
use App\Enums\PregnancyStatus;
use App\Enums\RiskLevel;
use App\Enums\RiskSource;
use App\Models\Mother;
use App\Models\Pregnancy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pregnancy>
 */
class PregnancyFactory extends Factory
{
    protected $model = Pregnancy::class;

    public function definition(): array
    {
        $lmp = now()->subWeeks(20)->toDateString();

        return [
            'uuid' => (string) Str::uuid(),
            'mother_id' => Mother::factory(),
            'pregnancy_number' => 1,
            'lmp_date' => $lmp,
            'lmp_certain' => true,
            'edd_date' => now()->subWeeks(20)->addDays(280)->toDateString(),
            'edd_method' => EddMethod::Lmp,
            'gestation_weeks_at_registration' => 20,
            'fetuses_count' => 1,
            'planned_delivery_place' => PlannedDeliveryPlace::Undecided,
            'risk_level' => RiskLevel::Normal,
            'risk_source' => RiskSource::Auto,
            'status' => PregnancyStatus::Active,
        ];
    }

    public function delivered(): static
    {
        return $this->state(fn () => [
            'status' => PregnancyStatus::Delivered,
            'outcome_date' => now()->toDateString(),
        ]);
    }
}
