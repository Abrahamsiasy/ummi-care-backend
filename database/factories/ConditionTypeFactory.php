<?php

namespace Database\Factories;

use App\Enums\ConditionCategory;
use App\Enums\PersonAppliesTo;
use App\Models\ConditionType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ConditionType>
 */
class ConditionTypeFactory extends Factory
{
    protected $model = ConditionType::class;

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
            'category' => ConditionCategory::Other,
            'applies_to' => PersonAppliesTo::Mother,
            'is_sensitive' => false,
        ];
    }
}
