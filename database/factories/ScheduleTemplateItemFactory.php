<?php

namespace Database\Factories;

use App\Enums\ScheduleAnchor;
use App\Enums\ScheduleCondition;
use App\Enums\ScheduleEventType;
use App\Models\ScheduleTemplate;
use App\Models\ScheduleTemplateItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleTemplateItem>
 */
class ScheduleTemplateItemFactory extends Factory
{
    protected $model = ScheduleTemplateItem::class;

    public function definition(): array
    {
        return [
            'schedule_template_id' => ScheduleTemplate::factory(),
            'sequence' => 1,
            'label' => 'ANC contact 1',
            'event_type' => ScheduleEventType::AncContact,
            'anchor' => ScheduleAnchor::Lmp,
            'offset_days' => 84,
            'offset_months' => 0,
            'window_before_days' => 7,
            'window_after_days' => 7,
            'condition' => ScheduleCondition::Always,
            'send_reminder' => true,
            'is_active' => true,
        ];
    }
}
