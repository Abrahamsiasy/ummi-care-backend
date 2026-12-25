<?php

namespace Database\Factories;

use App\Enums\VaccineAppliesTo;
use App\Models\Vaccine;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vaccine>
 */
class VaccineFactory extends Factory
{
    protected $model = Vaccine::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return array_merge([
            'code' => Str::snake(str_replace(' ', '_', $name)).'_'.fake()->unique()->numerify('###'),
            'name' => ucfirst($name),
            'is_active' => true,
            'is_draft' => true,
            'sort_order' => 0,
        ], $this->extra());
    }

    protected function extra(): array
    {
        return [
            'applies_to' => VaccineAppliesTo::Baby,
            'total_doses' => 1,
            'first_dose_number' => 1,
            'route' => 'intramuscular',
            'catch_up_max_age_months' => 59,
        ];
    }
}
