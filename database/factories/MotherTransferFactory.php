<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\Mother;
use App\Models\MotherTransfer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MotherTransfer>
 */
class MotherTransferFactory extends Factory
{
    protected $model = MotherTransfer::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'mother_id' => Mother::factory(),
            'from_facility_id' => Facility::factory(),
            'from_midwife_id' => User::factory(),
            'reason' => 'Moved',
            'transferred_by' => User::factory(),
            'transferred_at' => now(),
        ];
    }
}
