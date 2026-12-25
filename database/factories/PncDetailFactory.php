<?php

namespace Database\Factories;

use App\Models\PncDetail;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PncDetail>
 */
class PncDetailFactory extends Factory
{
    protected $model = PncDetail::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'visit_id' => Visit::factory(),
        ];
    }
}
