<?php

namespace Database\Factories;

use App\Models\Mother;
use App\Models\MotherMidwifeAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MotherMidwifeAssignment>
 */
class MotherMidwifeAssignmentFactory extends Factory
{
    protected $model = MotherMidwifeAssignment::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'mother_id' => Mother::factory(),
            'midwife_id' => User::factory(),
            'is_primary' => true,
            'assigned_at' => now(),
            'assigned_by' => User::factory(),
        ];
    }
}
