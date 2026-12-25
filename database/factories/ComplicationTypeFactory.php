<?php

namespace Database\Factories;

use App\Enums\ComplicationAppliesTo;
use App\Enums\Severity;
use App\Models\ComplicationType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ComplicationType>
 */
class ComplicationTypeFactory extends Factory
{
    protected $model = ComplicationType::class;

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
            'applies_to' => ComplicationAppliesTo::Pregnancy,
            'default_severity' => Severity::Moderate,
        ];
    }
}
