<?php

namespace Database\Factories;

use App\Enums\ReferralStatus;
use App\Enums\ReferralUrgency;
use App\Enums\TransportType;
use App\Models\Mother;
use App\Models\Referral;
use App\Models\ReferralReason;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Referral>
 */
class ReferralFactory extends Factory
{
    protected $model = Referral::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'subject_type' => 'mother',
            'subject_id' => Mother::factory(),
            'mother_id' => fn (array $attributes) => $attributes['subject_id'],
            'referral_reason_id' => ReferralReason::factory(),
            'urgency' => ReferralUrgency::Routine,
            'referred_at' => now(),
            'referred_by' => User::factory(),
            'transport' => TransportType::None,
            'follow_up_due_date' => now()->addDays(7)->toDateString(),
            'status' => ReferralStatus::Referred,
            'status_updated_at' => now(),
            'to_other_text' => 'District hospital',
        ];
    }
}
