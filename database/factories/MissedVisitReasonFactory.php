<?php

namespace Database\Factories;

use App\Models\MissedVisitReason;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MissedVisitReason>
 */
class MissedVisitReasonFactory extends Factory
{
    protected $model = MissedVisitReason::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return array_merge([
            'code' => Str::snake(str_replace(' ', '_', $name)).'_'.fake()->unique()->numerify('###'),
            'name' => ucfirst($name),
            'is_active' => true,
            'is_draft' => false,
            'sort_order' => 0,
        ], $this->extra());
    }

    protected function extra(): array
    {
        return [];
    }
}
