<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\StaffAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffAssignment>
 */
class StaffAssignmentFactory extends Factory
{
    protected $model = StaffAssignment::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'facility_id' => Facility::factory(),
            'is_primary' => true,
            'start_date' => now()->toDateString(),
        ];
    }
}
