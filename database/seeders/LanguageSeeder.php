<?php

namespace Database\Seeders;

use App\Enums\SmsEncoding;
use App\Models\Language;
use Illuminate\Database\Seeder;

class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        Language::query()->updateOrCreate(['code' => 'en'], [
            'name' => 'English',
            'native_name' => 'English',
            'is_rtl' => false,
            'sms_encoding' => SmsEncoding::Gsm7,
            'ui_enabled' => true,
            'sms_enabled' => true,
            'is_active' => true,
        ]);

        Language::query()->updateOrCreate(['code' => 'pga'], [
            'name' => 'Juba Arabic',
            'native_name' => 'Juba Arabic',
            'is_rtl' => false,
            'sms_encoding' => SmsEncoding::Gsm7,
            'ui_enabled' => false,
            'sms_enabled' => false,
            'is_active' => true,
        ]);
    }
}
