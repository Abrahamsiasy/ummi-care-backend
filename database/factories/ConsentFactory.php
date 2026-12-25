<?php

namespace Database\Factories;

use App\Enums\ConsentMethod;
use App\Enums\ConsentType;
use App\Models\Consent;
use App\Models\ConsentText;
use App\Models\Mother;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Consent>
 */
class ConsentFactory extends Factory
{
    protected $model = Consent::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'mother_id' => Mother::factory(),
            'consent_type' => ConsentType::DataStorage,
            'consent_text_id' => ConsentText::factory(),
            'granted' => true,
            'method' => ConsentMethod::VerbalWitnessed,
            'recorded_by' => User::factory(),
            'recorded_at' => now(),
        ];
    }
}
