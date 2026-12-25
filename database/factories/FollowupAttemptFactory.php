<?php

namespace Database\Factories;

use App\Enums\FollowupMethod;
use App\Enums\FollowupOutcome;
use App\Models\FollowupAttempt;
use App\Models\MissedVisitFollowup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FollowupAttempt>
 */
class FollowupAttemptFactory extends Factory
{
    protected $model = FollowupAttempt::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'missed_visit_followup_id' => MissedVisitFollowup::factory(),
            'attempted_at' => now(),
            'method' => FollowupMethod::PhoneCall,
            'outcome' => FollowupOutcome::NotReached,
            'recorded_by' => User::factory(),
        ];
    }
}
