<?php

namespace Database\Factories;

use App\Enums\VisitLocation;
use App\Enums\VisitType;
use App\Models\Mother;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Visit>
 */
class VisitFactory extends Factory
{
    protected $model = Visit::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'visit_type' => VisitType::Anc,
            'subject_type' => 'mother',
            'subject_id' => Mother::factory(),
            'mother_id' => fn (array $attributes) => $attributes['subject_id'],
            'visit_date' => now()->toDateString(),
            'location_type' => VisitLocation::Home,
            'recorded_by' => User::factory(),
            'has_danger_signs' => false,
            'has_alerts' => false,
            'recorded_late' => false,
            'is_possible_duplicate' => false,
        ];
    }
}
