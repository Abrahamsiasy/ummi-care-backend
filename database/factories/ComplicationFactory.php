<?php

namespace Database\Factories;

use App\Enums\RecordStatus;
use App\Enums\Severity;
use App\Models\Complication;
use App\Models\ComplicationType;
use App\Models\Mother;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Complication>
 */
class ComplicationFactory extends Factory
{
    protected $model = Complication::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'subject_type' => 'mother',
            'subject_id' => Mother::factory(),
            'complication_type_id' => ComplicationType::factory(),
            'detected_date' => now()->toDateString(),
            'severity' => Severity::Moderate,
            'status' => RecordStatus::Active,
        ];
    }
}
