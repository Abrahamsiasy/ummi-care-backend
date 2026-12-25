<?php

namespace Database\Factories;

use App\Enums\IllnessOutcome;
use App\Enums\Severity;
use App\Enums\TreatedAt;
use App\Models\Baby;
use App\Models\Illness;
use App\Models\IllnessType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Illness>
 */
class IllnessFactory extends Factory
{
    protected $model = Illness::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'baby_id' => Baby::factory(),
            'illness_type_id' => IllnessType::query()->value('id'),
            'onset_date' => now()->toDateString(),
            'severity' => Severity::Mild,
            'treated_at' => TreatedAt::Home,
            'outcome' => IllnessOutcome::Ongoing,
        ];
    }
}
