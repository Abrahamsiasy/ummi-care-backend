<?php

namespace Database\Factories;

use App\Models\DangerSign;
use App\Models\Visit;
use App\Models\VisitDangerSign;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VisitDangerSign>
 */
class VisitDangerSignFactory extends Factory
{
    protected $model = VisitDangerSign::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'visit_id' => Visit::factory(),
            'danger_sign_id' => DangerSign::factory(),
            'present' => false,
        ];
    }
}
