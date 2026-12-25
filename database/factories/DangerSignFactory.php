<?php

namespace Database\Factories;

use App\Enums\DangerSignAppliesTo;
use App\Enums\Urgency;
use App\Models\DangerSign;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DangerSign>
 */
class DangerSignFactory extends Factory
{
    protected $model = DangerSign::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return array_merge([
            'code' => Str::snake(str_replace(' ', '_', $name)).'_'.fake()->unique()->numerify('###'),
            'name' => ucfirst($name),
            'is_active' => true,
            'is_draft' => true,
            'sort_order' => 0,
        ], $this->extra());
    }

    protected function extra(): array
    {
        return [
            'applies_to' => DangerSignAppliesTo::Pregnancy,
            'suggests_referral' => false,
            'urgency' => Urgency::Urgent,
        ];
    }
}
