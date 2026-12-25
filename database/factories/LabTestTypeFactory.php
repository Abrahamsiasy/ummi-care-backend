<?php

namespace Database\Factories;

use App\Enums\LabResultType;
use App\Enums\PersonAppliesTo;
use App\Models\LabTestType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LabTestType>
 */
class LabTestTypeFactory extends Factory
{
    protected $model = LabTestType::class;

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
            'result_type' => LabResultType::Text,
            'options' => null,
            'is_sensitive' => false,
            'applies_to' => PersonAppliesTo::Mother,
        ];
    }
}
