<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Enums\MessageTemplateKey;
use App\Models\Language;
use App\Models\MessageTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageTemplate>
 */
class MessageTemplateFactory extends Factory
{
    protected $model = MessageTemplate::class;

    public function definition(): array
    {
        return [
            'key' => MessageTemplateKey::VisitReminder,
            'language_code' => fn () => Language::query()->where('code', 'en')->value('code') ?? Language::factory()->create(['code' => 'en'])->code,
            'body' => 'Hello {first_name}, your visit is on {visit_date}.',
            'version' => 1,
            'status' => ContentStatus::Draft,
        ];
    }
}
