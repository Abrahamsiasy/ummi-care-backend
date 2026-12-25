<?php

namespace Database\Factories;

use App\Enums\FeedingType;
use App\Models\BabyCheckupDetail;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BabyCheckupDetail>
 */
class BabyCheckupDetailFactory extends Factory
{
    protected $model = BabyCheckupDetail::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'visit_id' => Visit::factory(),
            'feeding_type' => FeedingType::ExclusiveBreastfeeding,
        ];
    }
}
