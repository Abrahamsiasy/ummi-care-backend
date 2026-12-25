<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Enums\TipAudience;
use App\Models\Language;
use App\Models\WeeklyTip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeeklyTip>
 */
class WeeklyTipFactory extends Factory
{
    protected $model = WeeklyTip::class;

    public function definition(): array
    {
        return [
            'audience' => TipAudience::Pregnancy,
            'week_number' => 12,
            'language_code' => fn () => Language::query()->where('code', 'en')->value('code') ?? Language::factory()->create(['code' => 'en'])->code,
            'body' => 'Please attend your next antenatal contact.',
            'source' => 'WHO ANC 2016',
            'status' => ContentStatus::Draft,
        ];
    }
}
