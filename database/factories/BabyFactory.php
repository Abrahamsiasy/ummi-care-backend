<?php

namespace Database\Factories;

use App\Enums\BabySex;
use App\Enums\BabyStatus;
use App\Enums\BirthOutcome;
use App\Enums\FeedingType;
use App\Models\Baby;
use App\Models\Delivery;
use App\Models\Mother;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Baby>
 */
class BabyFactory extends Factory
{
    protected $model = Baby::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'mother_id' => Mother::factory(),
            'delivery_id' => Delivery::factory(),
            'birth_order' => 1,
            'birth_outcome' => BirthOutcome::LiveBirth,
            'sex' => BabySex::Female,
            'birth_date' => now()->toDateString(),
            'gestation_weeks_at_birth' => 39,
            'is_preterm' => false,
            'birth_defects_present' => false,
            'current_feeding_type' => FeedingType::Unknown,
            'no_known_allergies' => false,
            'status' => BabyStatus::Alive,
        ];
    }
}
