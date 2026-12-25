<?php

namespace Database\Factories;

use App\Enums\ScheduleAppliesTo;
use App\Enums\ScheduleCondition;
use App\Enums\ScheduleEventType;
use App\Enums\ScheduleItemStatus;
use App\Models\Mother;
use App\Models\ScheduleItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ScheduleItem>
 */
class ScheduleItemFactory extends Factory
{
    protected $model = ScheduleItem::class;

    public function definition(): array
    {
        $due = now()->addDays(7)->toDateString();

        return [
            'uuid' => (string) Str::uuid(),
            'subject_type' => 'mother',
            'subject_id' => Mother::factory(),
            'mother_id' => fn (array $attributes) => $attributes['subject_id'],
            'applies_to' => ScheduleAppliesTo::Pregnancy,
            'event_type' => ScheduleEventType::AncContact,
            'label' => 'ANC contact',
            'condition' => ScheduleCondition::Always,
            'send_reminder' => true,
            'anchor_date' => now()->toDateString(),
            'due_date' => $due,
            'window_start' => now()->toDateString(),
            'window_end' => now()->addDays(14)->toDateString(),
            'is_manual' => true,
            'status' => ScheduleItemStatus::Upcoming,
            'status_changed_at' => now(),
            'completed_late' => false,
        ];
    }
}
