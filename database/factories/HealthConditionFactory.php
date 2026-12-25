<?php

namespace Database\Factories;

use App\Enums\InfoSource;
use App\Enums\RecordStatus;
use App\Models\ConditionType;
use App\Models\HealthCondition;
use App\Models\Mother;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<HealthCondition>
 */
class HealthConditionFactory extends Factory
{
    protected $model = HealthCondition::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'subject_type' => 'mother',
            'subject_id' => Mother::factory(),
            'condition_type_id' => ConditionType::factory(),
            'status' => RecordStatus::Active,
            'source' => InfoSource::SelfReported,
            'is_restricted' => false,
        ];
    }
}
