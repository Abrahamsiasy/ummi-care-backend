<?php

namespace Database\Factories;

use App\Models\SmsDeliveryReceipt;
use App\Models\SmsMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsDeliveryReceipt>
 */
class SmsDeliveryReceiptFactory extends Factory
{
    protected $model = SmsDeliveryReceipt::class;

    public function definition(): array
    {
        return [
            'sms_message_id' => SmsMessage::factory(),
            'provider_status' => 'delivered',
            'raw_payload' => ['status' => 'delivered'],
            'received_at' => now(),
        ];
    }
}
