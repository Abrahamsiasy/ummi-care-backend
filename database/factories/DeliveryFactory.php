<?php

namespace Database\Factories;

use App\Enums\AttendantType;
use App\Enums\DeliveryInfoSource;
use App\Enums\DeliveryMode;
use App\Enums\DeliveryPlaceType;
use App\Enums\MotherDeliveryOutcome;
use App\Models\Delivery;
use App\Models\Mother;
use App\Models\Pregnancy;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Delivery>
 */
class DeliveryFactory extends Factory
{
    protected $model = Delivery::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'pregnancy_id' => Pregnancy::factory(),
            'mother_id' => Mother::factory(),
            'delivery_date' => now()->toDateString(),
            'place_type' => DeliveryPlaceType::Home,
            'attendant_type' => AttendantType::Unknown,
            'delivery_mode' => DeliveryMode::Unknown,
            'babies_born_count' => 1,
            'mother_outcome' => MotherDeliveryOutcome::Well,
            'source' => DeliveryInfoSource::MotherReport,
            'recorded_late' => false,
            'recorded_by' => User::factory(),
        ];
    }
}
