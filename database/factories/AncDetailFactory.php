<?php

namespace Database\Factories;

use App\Models\AncDetail;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AncDetail>
 */
class AncDetailFactory extends Factory
{
    protected $model = AncDetail::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'visit_id' => Visit::factory(),
        ];
    }
}
