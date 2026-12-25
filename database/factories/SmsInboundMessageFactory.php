<?php

namespace Database\Factories;

use App\Models\SmsInboundMessage;
use App\Support\BlindIndex;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsInboundMessage>
 */
class SmsInboundMessageFactory extends Factory
{
    protected $model = SmsInboundMessage::class;

    public function definition(): array
    {
        $phone = '+211912345678';

        return [
            'phone' => $phone,
            'phone_hash' => BlindIndex::hash($phone),
            'body' => 'Hello',
            'is_stop' => false,
            'received_at' => now(),
        ];
    }
}
