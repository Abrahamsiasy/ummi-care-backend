<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Enums\ScheduleAppliesTo;
use App\Models\ScheduleTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleTemplate>
 */
class ScheduleTemplateFactory extends Factory
{
    protected $model = ScheduleTemplate::class;

    public function definition(): array
    {
        return [
            'name' => 'Test schedule',
            'applies_to' => ScheduleAppliesTo::Pregnancy,
            'version' => 1,
            'status' => ContentStatus::Draft,
            'source_reference' => 'Test source',
        ];
    }
}
