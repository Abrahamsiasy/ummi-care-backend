<?php

namespace Database\Factories;

use App\Enums\FollowupStatus;
use App\Models\MissedVisitFollowup;
use App\Models\Mother;
use App\Models\ScheduleItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MissedVisitFollowup>
 */
class MissedVisitFollowupFactory extends Factory
{
    protected $model = MissedVisitFollowup::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'schedule_item_id' => ScheduleItem::factory(),
            'mother_id' => Mother::factory(),
            'assigned_to' => User::factory(),
            'status' => FollowupStatus::Open,
            'opened_at' => now(),
        ];
    }
}
