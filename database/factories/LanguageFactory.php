<?php

namespace Database\Factories;

use App\Enums\SmsEncoding;
use App\Models\Language;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Language>
 */
class LanguageFactory extends Factory
{
    protected $model = Language::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('??'),
            'name' => fake()->unique()->languageCode(),
            'native_name' => null,
            'is_rtl' => false,
            'sms_encoding' => SmsEncoding::Gsm7,
            'ui_enabled' => false,
            'sms_enabled' => false,
            'is_active' => true,
        ];
    }
}
