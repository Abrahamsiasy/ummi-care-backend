<?php

namespace Database\Factories;

use App\Enums\LabPerformedAt;
use App\Models\LabResult;
use App\Models\LabTestType;
use App\Models\Mother;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LabResult>
 */
class LabResultFactory extends Factory
{
    protected $model = LabResult::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'subject_type' => 'mother',
            'subject_id' => Mother::factory(),
            'lab_test_type_id' => LabTestType::factory(),
            'test_date' => now()->toDateString(),
            'result_numeric' => 11.5,
            'performed_at' => LabPerformedAt::PointOfCare,
            'is_restricted' => false,
        ];
    }
}
