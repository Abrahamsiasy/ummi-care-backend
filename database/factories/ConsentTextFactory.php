<?php

namespace Database\Factories;

use App\Enums\ConsentType;
use App\Enums\ContentStatus;
use App\Models\ConsentText;
use App\Models\Language;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsentText>
 */
class ConsentTextFactory extends Factory
{
    protected $model = ConsentText::class;

    public function definition(): array
    {
        return [
            'consent_type' => ConsentType::DataStorage,
            'language_code' => fn () => Language::query()->where('code', 'en')->value('code') ?? Language::factory()->create(['code' => 'en'])->code,
            'version' => 1,
            'body' => 'Draft consent text for testing.',
            'status' => ContentStatus::Draft,
        ];
    }
}
