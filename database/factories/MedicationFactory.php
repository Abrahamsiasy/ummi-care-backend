<?php

namespace Database\Factories;

use App\Enums\MedicationFrequency;
use App\Enums\MedicationRoute;
use App\Enums\MedicationStatus;
use App\Enums\PrescriberType;
use App\Models\Medication;
use App\Models\Mother;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Medication>
 */
class MedicationFactory extends Factory
{
    protected $model = Medication::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'subject_type' => 'mother',
            'subject_id' => Mother::factory(),
            'name_free_text' => 'Iron',
            'frequency' => MedicationFrequency::OnceDaily,
            'route' => MedicationRoute::Oral,
            'start_date' => now()->toDateString(),
            'status' => MedicationStatus::Active,
            'prescriber_type' => PrescriberType::ProjectStaff,
            'is_restricted' => false,
        ];
    }
}
