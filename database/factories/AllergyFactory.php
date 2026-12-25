<?php

namespace Database\Factories;

use App\Enums\Severity;
use App\Models\Allergy;
use App\Models\AllergyType;
use App\Models\Mother;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Allergy>
 */
class AllergyFactory extends Factory
{
    protected $model = Allergy::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'subject_type' => 'mother',
            'subject_id' => Mother::factory(),
            'allergy_type_id' => AllergyType::factory(),
            'severity' => Severity::Unknown,
            'is_active' => true,
        ];
    }
}
