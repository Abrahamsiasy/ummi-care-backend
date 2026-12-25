<?php

namespace Database\Factories;

use App\Enums\RiskSource;
use App\Models\MotherRiskFactor;
use App\Models\Pregnancy;
use App\Models\RiskFactor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MotherRiskFactor>
 */
class MotherRiskFactorFactory extends Factory
{
    protected $model = MotherRiskFactor::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'pregnancy_id' => Pregnancy::factory(),
            'risk_factor_id' => RiskFactor::factory(),
            'source' => RiskSource::Auto,
        ];
    }
}
