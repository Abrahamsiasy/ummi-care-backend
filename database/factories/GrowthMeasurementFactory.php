<?php

namespace Database\Factories;

use App\Enums\MeasurementSource;
use App\Models\Baby;
use App\Models\GrowthMeasurement;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GrowthMeasurement>
 */
class GrowthMeasurementFactory extends Factory
{
    protected $model = GrowthMeasurement::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'baby_id' => Baby::factory(),
            'measured_on' => now()->toDateString(),
            'age_days' => 0,
            'weight_kg' => 3.2,
            'source' => MeasurementSource::Card,
        ];
    }
}
