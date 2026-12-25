<?php

namespace Database\Factories;

use App\Enums\VaccinationSource;
use App\Models\Mother;
use App\Models\Vaccination;
use App\Models\Vaccine;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vaccination>
 */
class VaccinationFactory extends Factory
{
    protected $model = Vaccination::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'subject_type' => 'mother',
            'subject_id' => Mother::factory(),
            'vaccine_id' => Vaccine::factory(),
            'dose_number' => 1,
            'given_date' => now()->toDateString(),
            'source' => VaccinationSource::Card,
        ];
    }
}
