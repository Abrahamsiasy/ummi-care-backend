<?php

namespace Database\Factories;

use App\Models\AncDetail;
use App\Models\AncFetalObservation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AncFetalObservation>
 */
class AncFetalObservationFactory extends Factory
{
    protected $model = AncFetalObservation::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'anc_detail_id' => AncDetail::factory(),
            'fetus_number' => 1,
        ];
    }
}
