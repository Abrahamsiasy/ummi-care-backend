<?php

namespace Database\Factories;

use App\Enums\MotherAccountStatus;
use App\Models\Mother;
use App\Models\MotherAccount;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<MotherAccount>
 */
class MotherAccountFactory extends Factory
{
    protected $model = MotherAccount::class;

    public function definition(): array
    {
        return [
            'mother_id' => Mother::factory(),
            'pin_hash' => Hash::make('654321'),
            'status' => MotherAccountStatus::Active,
            'failed_attempts' => 0,
        ];
    }

    public function locked(): static
    {
        return $this->state(fn () => [
            'status' => MotherAccountStatus::Locked,
            'failed_attempts' => 5,
        ]);
    }
}
