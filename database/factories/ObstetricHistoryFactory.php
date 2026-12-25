<?php

namespace Database\Factories;

use App\Models\Mother;
use App\Models\ObstetricHistory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ObstetricHistory>
 */
class ObstetricHistoryFactory extends Factory
{
    protected $model = ObstetricHistory::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'mother_id' => Mother::factory(),
            'previous_pregnancies_count' => 0,
            'previous_births_count' => 0,
            'living_children_count' => 0,
        ];
    }
}
