<?php

namespace Database\Factories;

use App\Enums\SmsRecipientType;
use App\Enums\SmsStatus;
use App\Enums\SmsType;
use App\Models\Mother;
use App\Models\SmsMessage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SmsMessage>
 */
class SmsMessageFactory extends Factory
{
    protected $model = SmsMessage::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'mother_id' => Mother::factory(),
            'recipient_type' => SmsRecipientType::Mother,
            'phone' => '+211912345678',
            'language_code' => 'en',
            'message_type' => SmsType::VisitReminder,
            'dedupe_key' => 'manual:'.Str::uuid(),
            'body' => 'Please attend your visit.',
            'parts_count' => 1,
            'scheduled_for' => now(),
            'status' => SmsStatus::Queued,
            'attempts' => 0,
        ];
    }
}
