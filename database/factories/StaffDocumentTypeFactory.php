<?php

namespace Database\Factories;

use App\Models\StaffDocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StaffDocumentType>
 */
class StaffDocumentTypeFactory extends Factory
{
    protected $model = StaffDocumentType::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return array_merge([
            'code' => Str::snake(str_replace(' ', '_', $name)).'_'.fake()->unique()->numerify('###'),
            'name' => ucfirst($name),
            'is_active' => true,
            'is_draft' => false,
            'sort_order' => 0,
        ], $this->extra());
    }

    protected function extra(): array
    {
        return [
            'requires_number' => false,
            'requires_issuer' => false,
            'requires_issue_date' => false,
            'requires_expiry_date' => false,
            'required_for_cadres' => null,
            'is_sensitive_number' => false,
        ];
    }
}
