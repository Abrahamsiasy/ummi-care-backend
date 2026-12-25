<?php

namespace Database\Factories;

use App\Enums\BloodGroup;
use App\Enums\MotherStatus;
use App\Enums\PhoneType;
use App\Enums\RegistrationChannel;
use App\Models\Area;
use App\Models\Facility;
use App\Models\Mother;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Mother>
 */
class MotherFactory extends Factory
{
    protected $model = Mother::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'date_of_birth' => now()->subYears(25)->toDateString(),
            'dob_estimated' => false,
            'phone_type' => PhoneType::None,
            'preferred_language_code' => 'en',
            'can_read_sms' => true,
            'area_id' => Area::factory(),
            'blood_group' => BloodGroup::Unknown,
            'no_known_allergies' => false,
            'facility_id' => Facility::factory(),
            'registration_date' => now()->toDateString(),
            'registration_channel' => RegistrationChannel::Dashboard,
            'registered_by' => User::factory(),
            'status' => MotherStatus::Active,
            'is_high_risk' => false,
        ];
    }

    public function highRisk(): static
    {
        return $this->state(fn () => ['is_high_risk' => true]);
    }
}
